<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Export {
	public static function init() {
		add_action('admin_post_lemomiz_export_csv', [__CLASS__, 'export_csv']);
		add_action('admin_post_lemomiz_export_json', [__CLASS__, 'export_json']);
		add_action('admin_post_lemomiz_import_json', [__CLASS__, 'import_json']);
	}
	private static function guard() {
		Lemomiz_FD_Security::require_capability();
		Lemomiz_FD_Security::verify_request_nonce();
	}
	public static function export_csv() {
		self::guard();
		$type = isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : 'expenses';
		$allowed = ['expenses', 'loans_full', 'personnel', 'products', 'customers', 'sales', 'monthly_report'];
		if (!in_array($type, $allowed, true)) {
			wp_die('نوع نامعتبر.');
		}
		$rows = self::build_csv_rows($type);
		nocache_headers();
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename=lemomiz-' . $type . '-' . gmdate('Ymd-His') . '.csv');
		$out = fopen('php://output', 'w');
		fwrite($out, "\xEF\xBB\xBF");
		if (!empty($rows)) {
			fputcsv($out, array_keys($rows[0]));
			foreach ($rows as $row) {
				fputcsv($out, array_map([__CLASS__, 'csv_cell'], (array) $row));
			}
		} else {
			fputcsv($out, ['no_data']);
		}
		fclose($out);
		exit();
	}
	public static function csv_cell($v) {
		if (is_string($v) && '' !== $v && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) && !is_numeric($v)) {
			return "'" . $v;
		}
		return $v;
	}
	private static function build_csv_rows($type) {
		global $wpdb;
		if ('expenses' === $type) {
			$t = Lemomiz_FD_Database::table('expenses');
			return (array) $wpdb->get_results("SELECT * FROM {$t} ORDER BY expense_date DESC", ARRAY_A);
		}
		if ('personnel' === $type) {
			$pp = Lemomiz_FD_Database::table('personnel_payments');
			$pe = Lemomiz_FD_Database::table('personnel');
			$rows = (array) $wpdb->get_results(
				"SELECT p.id, e.full_name, e.role, p.jalali_year, p.jalali_month, p.pay_date, p.amount, p.account_id, p.note FROM {$pp} p LEFT JOIN {$pe} e ON e.id = p.personnel_id ORDER BY p.pay_date DESC, p.id DESC",
				ARRAY_A
			);
			foreach ($rows as &$row) {
				$row['account'] = $row['account_id'] ? Lemomiz_FD_Finspace::account_label($row['account_id']) : '';
				unset($row['account_id']);
			}
			unset($row);
			return $rows;
		}
		if ('loans_full' === $type) {
			$loans = Lemomiz_FD_Database::table('loans');
			$inst = Lemomiz_FD_Database::table('loan_installments');
			$lrows = (array) $wpdb->get_results("SELECT * FROM {$loans} ORDER BY id DESC", ARRAY_A);
			$out = [];
			foreach ($lrows as $l) {
				$lender = $l['lender_name']
					? $l['lender_name']
					: ('partner' === $l['lender_type']
						? (string) $l['lender_partner_key']
						: '');
				$insts = (array) $wpdb->get_results(
					$wpdb->prepare("SELECT * FROM {$inst} WHERE loan_id = %d ORDER BY installment_no ASC", $l['id']),
					ARRAY_A
				);
				if (empty($insts)) {
					$out[] = [
						'loan_id' => $l['id'],
						'lender' => $lender,
						'amount' => $l['amount'],
						'total_repayment' => $l['total_repayment'],
						'repaid_amount' => $l['repaid_amount'],
						'balance' => $l['balance'],
						'installment_no' => '',
						'due_date' => '',
						'installment_amount' => '',
						'status' => '',
						'paid_date' => '',
						'paid_amount' => ''
					];
					continue;
				}
				foreach ($insts as $it) {
					$out[] = [
						'loan_id' => $l['id'],
						'lender' => $lender,
						'amount' => $l['amount'],
						'total_repayment' => $l['total_repayment'],
						'repaid_amount' => $l['repaid_amount'],
						'balance' => $l['balance'],
						'installment_no' => $it['installment_no'],
						'due_date' => $it['due_date'],
						'installment_amount' => $it['amount'],
						'status' => $it['status'],
						'paid_date' => $it['paid_date'],
						'paid_amount' => $it['paid_amount']
					];
				}
			}
			return $out;
		}
		if ('products' === $type) {
			if (!Lemomiz_FD_WooCommerce_Reader::is_active()) {
				return [];
			}
			$pc_table = Lemomiz_FD_Database::table('product_costs');
			$pc = (array) $wpdb->get_results("SELECT * FROM {$pc_table}", ARRAY_A);
			$costs = [];
			foreach ($pc as $c) {
				$costs[(int) $c['woo_product_id']] = $c;
			}
			$out = [];
			$page = 1;
			do {
				$data = Lemomiz_FD_WooCommerce_Reader::get_product_rows($page, 100, '');
				foreach ($data['items'] as $p) {
					$c = isset($costs[$p['product_id']]) ? $costs[$p['product_id']] : null;
					$cost = $c
						? (float) $c['material_cost'] +
							(float) $c['production_cost'] +
							(float) $c['packaging_cost'] +
							(float) $c['shipping_cost']
						: 0;
					$profit = (float) $p['price'] - $cost;
					$out[] = [
						'product_id' => $p['product_id'],
						'name' => $p['name'],
						'type' => $p['type'],
						'sku' => $p['sku'],
						'price' => $p['price'],
						'stock' => null === $p['stock'] ? '' : $p['stock'],
						'unit_cost' => $cost,
						'profit' => $profit,
						'profit_percent' => $p['price'] > 0 ? round(($profit / (float) $p['price']) * 100, 1) : 0
					];
				}
				$page++;
			} while ($page <= $data['pages'] && $page <= 50);
			return $out;
		}
		if ('customers' === $type) {
			[$cy] = Lemomiz_FD_Jalali::current_shamsi();
			$yr = Lemomiz_FD_Jalali::shamsi_year_range($cy);
			$data = Lemomiz_FD_Customers::analyze(0, [
				'from' => substr($yr['start'], 0, 10),
				'to' => substr($yr['end'], 0, 10)
			]);
			$out = [];
			foreach ($data['customers'] as $c) {
				$out[] = [
					'name' => $c['name'],
					'phone' => $c['phone'],
					'email' => $c['email'],
					'state' => $c['state'],
					'city' => $c['city'],
					'orders' => $c['orders'],
					'revenue' => $c['revenue'],
					'last_order' => $c['last_date'],
					'source' => $c['source']
				];
			}
			return $out;
		}
		if ('sales' === $type) {
			if (!Lemomiz_FD_WooCommerce_Reader::is_active()) {
				return [];
			}
			[$cy] = Lemomiz_FD_Jalali::current_shamsi();
			$yr = Lemomiz_FD_Jalali::shamsi_year_range($cy);
			$s = Lemomiz_FD_WooCommerce_Reader::get_range_sales(substr($yr['start'], 0, 10), substr($yr['end'], 0, 10));
			$out = [];
			foreach ($s['orders'] as $o) {
				$items = [];
				foreach ($o['items'] as $it) {
					$items[] = $it['name'] . ' x' . $it['qty'];
				}
				$out[] = [
					'order' => $o['number'],
					'date' => $o['date'],
					'customer' => $o['customer_name'],
					'items' => implode(' | ', $items),
					'total' => $o['total'],
					'discount' => $o['discount'],
					'payment' => $o['payment_title'],
					'status' => $o['status']
				];
			}
			return $out;
		}
		if ('monthly_report' === $type) {
			[$cy] = Lemomiz_FD_Jalali::current_shamsi();
			$out = [];
			for ($m = 1; $m <= 12; $m++) {
				$r = Lemomiz_FD_Calculator::monthly_report($cy, $m);
				$out[] = [
					'month' => Lemomiz_FD_Jalali::$months[$m],
					'revenue' => $r['revenue'],
					'direct_costs' => $r['direct_costs'],
					'gross_profit' => $r['gross_profit'],
					'operating_costs' => $r['operating_costs'],
					'personnel_salaries' => $r['personnel_salaries'],
					'operating_profit' => $r['operating_profit'],
					'loan_repay' => $r['loan_repay'],
					'reserves_total' => $r['reserves_total'],
					'distributable' => $r['distributable']
				];
			}
			return $out;
		}
		return [];
	}
	public static function export_json() {
		self::guard();
		global $wpdb;
		$tables = [
			'expenses',
			'rnd',
			'loans',
			'loan_payments',
			'loan_installments',
			'product_costs',
			'production',
			'stock_logs',
			'customer_meta',
			'monthly_settings',
			'settings',
			'personnel',
			'personnel_payments',
			'fin_spaces',
			'fin_accounts',
			'fin_tx',
			'payment_models',
			'payment_receivables',
			'gateway_monthly_settlements',
			'invoices'
		];
		$data = [
			'plugin' => 'lemomiz-finance-dashboard',
			'version' => LEMOMIZ_FD_VERSION,
			'exported_at' => current_time('mysql'),
			'tables' => []
		];
		foreach ($tables as $t) {
			$table = Lemomiz_FD_Database::table($t);
			$data['tables'][$t] = $wpdb->get_results("SELECT * FROM {$table}", ARRAY_A);
		}
		nocache_headers();
		header('Content-Type: application/json; charset=utf-8');
		header('Content-Disposition: attachment; filename=lemomiz-backup-' . gmdate('Ymd-His') . '.json');
		echo wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
		exit();
	}
	public static function import_json() {
		self::guard();
		global $wpdb;
		if (empty($_FILES['backup_file']['tmp_name'])) {
			wp_safe_redirect(self::back_url('import_error'));
			exit();
		}
		$file = $_FILES['backup_file'];
		$check = wp_check_filetype(sanitize_file_name((string) $file['name']), ['json' => 'application/json']);
		$size = isset($file['size']) ? (int) $file['size'] : 0;
		if (
			'json' !== $check['ext'] ||
			!is_uploaded_file($file['tmp_name']) ||
			$size <= 0 ||
			$size > 30 * MB_IN_BYTES ||
			!empty($file['error'])
		) {
			wp_safe_redirect(self::back_url('import_error'));
			exit();
		}
		$contents = file_get_contents($file['tmp_name']);
		$json = json_decode($contents, true);
		if (!is_array($json) || empty($json['tables']) || 'lemomiz-finance-dashboard' !== ($json['plugin'] ?? '')) {
			wp_safe_redirect(self::back_url('import_error'));
			exit();
		}
		self::restore_tables($json['tables']);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_safe_redirect(self::back_url('import_ok'));
		exit();
	}
	public static function restore_tables($tables) {
		global $wpdb;
		$allowed = [
			'expenses',
			'rnd',
			'loans',
			'loan_payments',
			'loan_installments',
			'partner_transactions',
			'product_costs',
			'production',
			'stock_logs',
			'customer_meta',
			'monthly_settings',
			'settings',
			'personnel',
			'personnel_payments',
			'fin_spaces',
			'fin_accounts',
			'fin_tx',
			'payment_models',
			'payment_receivables',
			'gateway_monthly_settlements',
			'invoices'
		];
		foreach ((array) $tables as $t => $rows) {
			if (!in_array($t, $allowed, true) || !is_array($rows)) {
				continue;
			}
			$table = Lemomiz_FD_Database::table($t);
			$cols = array_flip((array) $wpdb->get_col("SHOW COLUMNS FROM {$table}"));
			if (!$cols) {
				continue;
			}
			foreach ($rows as $row) {
				if (!is_array($row)) {
					continue;
				}
				$rid = isset($row['id']) ? (int) $row['id'] : 0;
				unset($row['id']);
				$row = array_intersect_key($row, $cols);
				foreach ($row as $ck => $cv) {
					if (is_array($cv) || is_object($cv)) {
						unset($row[$ck]);
					} elseif (is_string($cv) && is_serialized($cv) && preg_match('/(^|[;{])O:\d+:/', $cv)) {
						unset($row[$ck]);
					}
				}
				if (!$row) {
					continue;
				}
				if ($rid > 0) {
					$row = ['id' => $rid] + $row;
					$wpdb->replace($table, $row);
				} else {
					$wpdb->insert($table, $row);
				}
			}
		}
	}
	private static function back_url($flag) {
		return add_query_arg(
			['page' => LEMOMIZ_FD_SLUG, 'view' => 'backup', 'lmz_flag' => $flag],
			admin_url('admin.php')
		);
	}
	public static function url($action, $args = []) {
		$args = array_merge(['action' => $action], $args);
		$url = add_query_arg($args, admin_url('admin-post.php'));
		return wp_nonce_url($url, Lemomiz_FD_Security::NONCE_ACTION);
	}
}
