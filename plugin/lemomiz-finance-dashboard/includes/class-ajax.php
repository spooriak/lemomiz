<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Ajax {
	public static function init() {
		add_action('wp_ajax_lemomiz_finance', [__CLASS__, 'dispatch']);
	}
	public static function dispatch() {
		Lemomiz_FD_Security::verify_ajax_nonce();
		if (!Lemomiz_FD_Security::can()) {
			wp_send_json_error(['message' => 'دسترسی غیرمجاز.'], 403);
		}
		$route = isset($_POST['route']) ? sanitize_key(wp_unslash($_POST['route'])) : '';
		if ('license_save' === $route) {
			self::license_save();
		}
		if (!Lemomiz_FD_License::is_valid()) {
			wp_send_json_error(['message' => 'افزونه فعال نشده است.'], 403);
		}
		$map = [
			'expense_save' => 'expense_save',
			'expense_realize' => 'expense_realize',
			'expense_delete' => 'expense_delete',
			'rnd_save' => 'rnd_save',
			'rnd_delete' => 'rnd_delete',
			'loan_save' => 'loan_save',
			'loan_delete' => 'loan_delete',
			'loan_payment_save' => 'loan_payment_save',
			'loan_payment_delete' => 'loan_payment_delete',
			'loan_installment_pay' => 'loan_installment_pay',
			'loan_installment_unpay' => 'loan_installment_unpay',
			'loan_installment_save' => 'loan_installment_save',
			'loan_installment_delete' => 'loan_installment_delete',
			'loan_installment_regenerate' => 'loan_installment_regenerate',
			'monthly_settings_save' => 'monthly_settings_save',
			'monthly_settings_delete' => 'monthly_settings_delete',
			'gw_model_save' => 'gw_model_save',
			'gw_model_delete' => 'gw_model_delete',
			'gw_model_rebuild' => 'gw_model_rebuild',
			'gw_receivable_pay' => 'gw_receivable_pay',
			'gw_receivable_clear' => 'gw_receivable_clear',
			'gw_order_assign' => 'gw_order_assign',
			'gw_backfill' => 'gw_backfill',
			'gw_settlement_save' => 'gw_settlement_save',
			'gw_settlement_delete' => 'gw_settlement_delete',
			'gw_month_receivables' => 'gw_month_receivables',
			'product_cost_save' => 'product_cost_save',
			'product_cost_bulk_save' => 'product_cost_bulk_save',
			'product_cost_delete' => 'product_cost_delete',
			'production_save' => 'production_save',
			'production_delete' => 'production_delete',
			'customer_source_save' => 'customer_source_save',
			'personnel_save' => 'personnel_save',
			'personnel_delete' => 'personnel_delete',
			'personnel_pay_save' => 'personnel_pay_save',
			'personnel_pay_delete' => 'personnel_pay_delete',
			'fin_space_save' => 'fin_space_save',
			'fin_space_delete' => 'fin_space_delete',
			'fin_account_save' => 'fin_account_save',
			'fin_account_delete' => 'fin_account_delete',
			'fin_account_move' => 'fin_account_move',
			'fin_tx_save' => 'fin_tx_save',
			'fin_tx_delete' => 'fin_tx_delete',
			'txn_save' => 'txn_save',
			'notif_read' => 'notif_read',
			'c2c_save' => 'c2c_save',
			'label_data' => 'label_data',
			'wholesale_save' => 'wholesale_save',
			'catalog_data' => 'catalog_data',
			'invoice_data' => 'invoice_data',
			'invoice_save' => 'invoice_save',
			'salary_grid_save' => 'salary_grid_save',
			'settings_save' => 'settings_save',
			'api_settings_save' => 'api_settings_save',
			'api_key_rotate' => 'api_key_rotate',
			'refresh_report' => 'refresh_report'
		];
		if (!isset($map[$route])) {
			wp_send_json_error(['message' => 'عملیات نامعتبر.'], 400);
		}
		$read_only = in_array($route, ['notif_read', 'label_data', 'catalog_data', 'invoice_data', 'gw_month_receivables'], true);
		$req_id = isset($_POST['req_id'])
			? preg_replace('/[^a-z0-9]/', '', strtolower((string) wp_unslash($_POST['req_id'])))
			: '';
		if (!$read_only && '' !== $req_id) {
			$rk = 'lemomiz_fd_req_' . get_current_user_id() . '_' . substr($req_id, 0, 24);
			if (get_transient($rk)) {
				wp_send_json_error(['message' => 'این درخواست قبلاً ارسال شده است.', 'duplicate' => true], 409);
			}
			set_transient($rk, 1, 2 * MINUTE_IN_SECONDS);
		}
		if (!$read_only && class_exists('Lemomiz_FD_Notifications')) {
			Lemomiz_FD_Notifications::flush();
		}
		call_user_func([__CLASS__, $map[$route]]);
	}
	private static function license_save() {
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => 'فعال‌سازی فقط با حساب مدیر کل سایت ممکن است.'], 403);
		}
		$key = isset($_POST['license_key'])
			? preg_replace('/[^A-Za-z0-9_\-.]/', '', (string) wp_unslash($_POST['license_key']))
			: '';
		$res = Lemomiz_FD_License::activate($key);
		if (!$res['valid']) {
			wp_send_json_error(['message' => Lemomiz_FD_License::reason_text($res['reason'])], 400);
		}
		wp_send_json_success(['message' => 'افزونه فعال شد.']);
	}
	private static function txn_save() {
		$cat = sanitize_key(wp_unslash((string) ($_POST['category'] ?? '')));
		$kind = Lemomiz_FD_Security::key_value($_POST['kind'] ?? '', ['expense', 'salary', 'transfer'], '');
		$id0 = Lemomiz_FD_Security::int($_POST['id'] ?? 0) <= 0;
		if ('' === $kind || ($id0 && in_array($cat, ['salary', 'transfer'], true))) {
			$kind = 'transfer' === $cat ? 'transfer' : ('salary' === $cat ? 'salary' : 'expense');
		}
		if ('expense' === $kind && 'transfer' === $cat) {
			wp_send_json_error(['message' => 'دسته‌ی «انتقال پول» برای هزینه قابل استفاده نیست.'], 400);
		}
		$g = function ($k) {
			return isset($_POST[$k]) ? wp_unslash($_POST[$k]) : '';
		};
		$id = $g('id');
		$amt = $g('amount');
		$date = $g('date');
		$note = $g('note');
		$acc = $g('account_id');
		$to = $g('to_account_id');
		$ttl = $g('title');
		$new = ['id' => $id, 'amount' => $amt, 'note' => $note, 'account_id' => $acc];
		if ('salary' === $kind) {
			$new += [
				'personnel_id' => $g('personnel_id'),
				'pay_jy' => $g('sal_jy'),
				'pay_jm' => $g('sal_jm'),
				'pay_date' => $date,
				'to_account_id' => $to
			];
		} elseif ('transfer' === $kind) {
			$new += ['tx_type' => 'transfer', 'tx_date' => $date, 'to_account_id' => $to, 'title' => $ttl];
		} else {
			$new += [
				'description' => $ttl,
				'date' => $date,
				'category' => $g('category'),
				'is_realized' => $g('is_realized')
			];
		}
		$_POST = array_map(function ($v) {
			return is_string($v) ? wp_slash($v) : $v;
		}, $new);
		if ('salary' === $kind) {
			self::personnel_pay_save();
		} elseif ('transfer' === $kind) {
			self::fin_tx_save();
		} else {
			self::expense_save();
		}
	}
	private static function valid_account($raw) {
		$acc = Lemomiz_FD_Security::int($raw);
		return $acc > 0 && '' !== Lemomiz_FD_Finspace::account_label($acc) ? $acc : null;
	}
	private static function wholesale_save() {
		$mins = isset($_POST['ws_min']) ? array_values((array) wp_unslash($_POST['ws_min'])) : [];
		$pcts = isset($_POST['ws_pct']) ? array_values((array) wp_unslash($_POST['ws_pct'])) : [];
		$tiers = [];
		foreach (array_slice($mins, 0, 12) as $i => $mn) {
			$min = Lemomiz_FD_Security::int($mn);
			$pct = Lemomiz_FD_Security::amount($pcts[$i] ?? 0);
			if ($min < 1 || $pct <= 0) {
				continue;
			}
			if ($pct >= 100) {
				wp_send_json_error(['message' => 'درصد تخفیف باید کمتر از ۱۰۰ باشد.'], 400);
			}
			$tiers[$min] = ['min' => $min, 'pct' => round($pct, 2)];
		}
		ksort($tiers);
		if (!$tiers) {
			wp_send_json_error(['message' => 'دست‌کم یک پله (حداقل تعداد و درصد تخفیف) وارد کنید.'], 400);
		}
		$cfg = [];
		foreach (['title', 'phone', 'web', 'instagram', 'telegram'] as $k) {
			$cfg[$k] = Lemomiz_FD_Security::text($_POST['ws_' . $k] ?? '');
		}
		$cfg['note'] = Lemomiz_FD_Security::textarea($_POST['ws_note'] ?? '');
		Lemomiz_FD_Settings::set('wholesale_tiers', wp_json_encode(array_values($tiers)));
		Lemomiz_FD_Settings::set('wholesale_cfg', wp_json_encode($cfg, JSON_UNESCAPED_UNICODE));
		wp_send_json_success(['message' => 'پله‌های فروش عمده ذخیره شد.']);
	}
	private static function catalog_data() {
		$all = !empty($_POST['all']);
		$ids = isset($_POST['ids'])
			? array_values(array_filter(array_map('absint', (array) wp_unslash($_POST['ids']))))
			: [];
		if (!$all && !$ids) {
			wp_send_json_error(['message' => 'محصولی انتخاب نشده است.'], 400);
		}
		wp_send_json_success(
			array_merge(['message' => ''], Lemomiz_FD_WooCommerce_Reader::catalog_data($all ? [] : $ids))
		);
	}
	/** Read-only list of the installments behind one row of the monthly gateway settlement. */
	private static function gw_month_receivables() {
		$jy = Lemomiz_FD_Security::int($_POST['jy'] ?? 0);
		$jm = Lemomiz_FD_Security::int($_POST['jm'] ?? 0);
		$mid = Lemomiz_FD_Security::int($_POST['model_id'] ?? 0);
		if ($jy < 1300 || $jy > 1600 || $jm < 1 || $jm > 12 || $mid < 1) {
			wp_send_json_error(['message' => 'درخواست نامعتبر است.'], 400);
		}
		$model = Lemomiz_FD_Gateway::get_model($mid);
		$sts = Lemomiz_FD_Gateway::settlements_for_month($jy, $jm);
		$def = Lemomiz_FD_Gateway::settlement_account($sts[$mid] ?? null, $model);
		$labels = Lemomiz_FD_Gateway::receivable_status_labels();
		$m = function ($v) {
			return esc_html(Lemomiz_FD_Jalali::money($v));
		};
		$fa = function ($v) {
			return esc_html(Lemomiz_FD_Jalali::to_persian_digits($v));
		};
		$today = current_time('Y-m-d');
		$sum = ['gross' => 0.0, 'fee' => 0.0, 'net' => 0.0, 'paid' => 0.0];
		$rows = '';
		$list = Lemomiz_FD_Gateway::month_receivables($jy, $jm, $mid);
		foreach ($list as $r) {
			$st = (string) $r['paid_status'];
			[$sl, $sc] = $labels[$st] ?? [$st, 'lmz-chip-muted'];
			if ('unpaid' === $st && $r['due_date'] < $today) {
				$sc = 'lmz-chip-overdue';
			}
			$acc = (int) $r['account_id'] > 0 ? (int) $r['account_id'] : (int) $def;
			$sum['gross'] += (float) $r['gross_installment_amount'];
			$sum['fee'] += (float) $r['fee_amount'];
			$sum['net'] += (float) $r['net_expected_amount'];
			$sum['paid'] += (float) $r['actual_paid_amount'];
			$rows .=
				'<tr><td>' .
				$fa($r['order_number']) .
				'</td><td>' .
				$fa($r['installment_number'] . '/' . $r['total_installments']) .
				'</td><td>' .
				esc_html(Lemomiz_FD_Jalali::to_shamsi_string($r['due_date'])) .
				'</td><td>' .
				$m($r['gross_installment_amount']) .
				'</td><td>' .
				$m($r['fee_amount']) .
				'</td><td><b>' .
				$m($r['net_expected_amount']) .
				'</b></td><td>' .
				(null !== $r['actual_paid_amount'] ? $m($r['actual_paid_amount']) : '<span class="lmz-muted">-</span>') .
				'</td><td>' .
				Lemomiz_FD_Finspace::account_html($acc) .
				'</td><td><span class="lmz-chip ' .
				esc_attr($sc) .
				'">' .
				esc_html($sl) .
				'</span></td></tr>';
		}
		$html =
			'<div class="lmz-table-scroll"><table class="lmz-table lmz-table-sm"><thead><tr><th>سفارش</th><th>قسط</th><th>سررسید</th><th>ناخالص</th><th>کارمزد</th><th>خالص مورد انتظار</th><th>واریز واقعی</th><th>حساب واریز</th><th>وضعیت</th></tr></thead><tbody>' .
			($rows ? $rows : '<tr><td colspan="9" class="lmz-muted">قسطی برای این درگاه در این ماه نیست.</td></tr>') .
			'</tbody>' .
			($rows
				? '<tfoot><tr class="lmz-row-total"><td colspan="3">جمع ' .
					$fa(count($list)) .
					' قسط</td><td>' .
					$m($sum['gross']) .
					'</td><td>' .
					$m($sum['fee']) .
					'</td><td><b>' .
					$m($sum['net']) .
					'</b></td><td>' .
					$m($sum['paid']) .
					'</td><td colspan="2"></td></tr></tfoot>'
				: '') .
			'</table></div>';
		wp_send_json_success([
			'message' => '',
			'title' => ($model ? $model['name'] : 'درگاه') . '، ' . Lemomiz_FD_Jalali::$months[$jm] . ' ' . Lemomiz_FD_Jalali::to_persian_digits($jy),
			'html' => $html
		]);
	}
	private static function invoice_data() {
		$p = Lemomiz_FD_Invoice::order_payload(Lemomiz_FD_Security::int($_POST['order_id'] ?? 0));
		if (!$p) {
			wp_send_json_error(['message' => 'سفارش پیدا نشد.'], 404);
		}
		wp_send_json_success(array_merge(['message' => ''], $p));
	}
	private static function invoice_save() {
		$oid = Lemomiz_FD_Security::int($_POST['order_id'] ?? 0);
		$kind = Lemomiz_FD_Security::key_value($_POST['kind'] ?? '', ['invoice', 'proforma'], '');
		if ('' === $kind || !Lemomiz_FD_WooCommerce_Reader::get_order_basic($oid)) {
			wp_send_json_error(['message' => 'سفارش یا نوع برگه نامعتبر است.'], 400);
		}
		$raw = json_decode((string) wp_unslash($_POST['doc'] ?? ''), true);
		$doc = Lemomiz_FD_Invoice::sanitize($raw);
		if (!$doc['items']) {
			wp_send_json_error(['message' => 'دست‌کم یک ردیف کالا لازم است.'], 400);
		}
		$row = Lemomiz_FD_Invoice::save(
			$oid,
			$kind,
			$doc,
			Lemomiz_FD_Security::int($_POST['suffix'] ?? 1),
			!empty($_POST['reset'])
		);
		if (is_wp_error($row)) {
			wp_send_json_error(['message' => $row->get_error_message()], 409);
		}
		wp_send_json_success([
			'message' => ('proforma' === $kind ? 'پیش‌فاکتور ' : 'فاکتور ') . $row['number'] . ' ذخیره شد.',
			'number' => $row['number'],
			'suffix' => (int) $row['seq'],
			'base' => Lemomiz_FD_Invoice::number_base(
				$kind,
				(int) $row['jy'],
				Lemomiz_FD_WooCommerce_Reader::get_order_basic($oid)['number']
			),
			'issue_date' => Lemomiz_FD_Jalali::to_shamsi_string($row['issue_date'], false)
		]);
	}
	private static function label_data() {
		$ids = isset($_POST['ids']) ? array_map('absint', (array) wp_unslash($_POST['ids'])) : [];
		$ids = array_values(array_filter($ids));
		if (empty($ids)) {
			wp_send_json_error(['message' => 'سفارشی انتخاب نشده است.'], 400);
		}
		wp_send_json_success(['message' => '', 'labels' => Lemomiz_FD_WooCommerce_Reader::label_data($ids)]);
	}
	private static function c2c_save() {
		$oid = Lemomiz_FD_Security::int($_POST['order_id'] ?? ($_POST['id'] ?? 0));
		$acc = Lemomiz_FD_Security::int($_POST['account_id'] ?? 0);
		$order = $oid > 0 ? Lemomiz_FD_WooCommerce_Reader::get_order_basic($oid) : null;
		if (!$order || !Lemomiz_FD_Gateway::is_card_to_card($order['payment_title'], $order['payment_method'])) {
			wp_send_json_error(['message' => 'سفارش کارت به کارت پیدا نشد.'], 400);
		}
		if ($acc > 0 && !Lemomiz_FD_Finspace::account_label($acc)) {
			wp_send_json_error(['message' => 'حساب نامعتبر است.'], 400);
		}
		$date =
			isset($_POST['date']) && '' !== trim((string) $_POST['date'])
				? Lemomiz_FD_Jalali::shamsi_input_to_gregorian(wp_unslash($_POST['date']))
				: '';
		$actual =
			isset($_POST['actual']) && '' !== trim((string) $_POST['actual'])
				? Lemomiz_FD_Security::amount($_POST['actual'])
				: null;
		$fee = Lemomiz_FD_Security::amount($_POST['fee'] ?? 0);
		if ($acc > 0 && $fee > (float) $order['total']) {
			wp_send_json_error(['message' => 'کارمزد از مبلغ سفارش بیشتر است.'], 400);
		}
		Lemomiz_FD_Gateway::save_card_to_card(
			$order,
			$acc,
			$date,
			$actual,
			$fee,
			Lemomiz_FD_Security::textarea($_POST['note'] ?? '')
		);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => $acc > 0 ? 'تسویه‌ی کارت به کارت ثبت شد.' : 'تسویه‌ی کارت به کارت پاک شد.']);
	}
	private static function notif_read() {
		$key = isset($_POST['key']) ? sanitize_text_field(wp_unslash($_POST['key'])) : '';
		$read = !isset($_POST['read']) || '0' !== (string) $_POST['read'];
		if ('all' === $key) {
			$keys = [];
			foreach (Lemomiz_FD_Notifications::active() as $it) {
				$keys[] = $it['key'];
			}
		} elseif (Lemomiz_FD_Notifications::valid_key($key)) {
			$keys = [$key];
		} else {
			wp_send_json_error(['message' => 'اعلان نامعتبر.'], 400);
		}
		Lemomiz_FD_Notifications::set_read($keys, $read);
		wp_send_json_success([
			'unread' => Lemomiz_FD_Notifications::unread_count(),
			'message' => $read ? 'خوانده شد.' : 'به خوانده‌نشده‌ها برگشت.'
		]);
	}
	private static function expense_save() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('expenses');
		$cats = array_keys(Lemomiz_FD_Calculator::expense_categories());
		$srcs = array_keys(Lemomiz_FD_Calculator::payment_sources());
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$acc = Lemomiz_FD_Security::int($_POST['account_id'] ?? 0);
		if ($acc <= 0) {
			$acc = Lemomiz_FD_Finspace::default_account_id();
		}
		if ('' === trim((string) ($_POST['description'] ?? ''))) {
			wp_send_json_error(['message' => 'نام هزینه را وارد کنید.'], 400);
		}
		$data = [
			'expense_date' => Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['date'] ?? ''),
			'category' => Lemomiz_FD_Security::key_value($_POST['category'] ?? '', $cats, 'other'),
			'description' => Lemomiz_FD_Security::text($_POST['description'] ?? ''),
			'amount' => Lemomiz_FD_Security::amount($_POST['amount'] ?? 0),
			'account_id' => $acc > 0 ? $acc : null,
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
			'is_realized' => !empty($_POST['is_realized']) ? 1 : 0,
			'updated_at' => current_time('mysql')
		];
		if ($id > 0) {
			$wpdb->update($table, $data, ['id' => $id]);
		} else {
			$data['payer'] = 'business';
			$data['payment_source'] = 'business';
			$data['created_by'] = get_current_user_id();
			$data['created_at'] = current_time('mysql');
			$wpdb->insert($table, $data);
			$id = (int) $wpdb->insert_id;
		}
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['id' => $id, 'message' => 'هزینه ذخیره شد.']);
	}
	private static function expense_realize() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$t = Lemomiz_FD_Database::table('expenses');
		$cur = $wpdb->get_var($wpdb->prepare("SELECT is_realized FROM {$t} WHERE id = %d", $id));
		if (null === $cur) {
			wp_send_json_error(['message' => 'هزینه یافت نشد.'], 404);
		}
		$new = (int) $cur ? 0 : 1;
		$wpdb->update($t, ['is_realized' => $new, 'updated_at' => current_time('mysql')], ['id' => $id]);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success([
			'message' => $new ? 'هزینه محقق شد و در حساب‌ها منظور شد.' : 'هزینه به حالت «در انتظار» برگشت.'
		]);
	}
	private static function expense_delete() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$table = Lemomiz_FD_Database::table('expenses');
		$wpdb->delete($table, ['id' => $id], ['%d']);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'هزینه حذف شد.']);
	}
	private static function rnd_save() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('rnd');
		$srcs = array_keys(Lemomiz_FD_Calculator::rnd_sources());
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$data = [
			'rnd_date' => Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['date'] ?? ''),
			'title' => Lemomiz_FD_Security::text($_POST['title'] ?? ''),
			'amount' => Lemomiz_FD_Security::amount($_POST['amount'] ?? 0),
			'payment_source' => Lemomiz_FD_Security::key_value($_POST['payment_source'] ?? '', $srcs, 'business'),
			'description' => Lemomiz_FD_Security::textarea($_POST['description'] ?? ''),
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
			'updated_at' => current_time('mysql')
		];
		$fmt = ['%s', '%s', '%f', '%s', '%s', '%s', '%s'];
		if ($id > 0) {
			$wpdb->update($table, $data, ['id' => $id], $fmt, ['%d']);
		} else {
			$data['created_by'] = get_current_user_id();
			$data['created_at'] = current_time('mysql');
			$fmt[] = '%d';
			$fmt[] = '%s';
			$wpdb->insert($table, $data, $fmt);
			$id = (int) $wpdb->insert_id;
		}
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['id' => $id, 'message' => 'رکورد R&D ذخیره شد.']);
	}
	private static function rnd_delete() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$table = Lemomiz_FD_Database::table('rnd');
		$wpdb->delete($table, ['id' => $id], ['%d']);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'حذف شد.']);
	}
	private static function loan_save() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('loans');
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$lender_type = Lemomiz_FD_Security::key_value($_POST['lender_type'] ?? '', ['external'], 'external');
		$partner_key = '';
		$amount = Lemomiz_FD_Security::amount($_POST['amount'] ?? 0);
		$rate = Lemomiz_FD_Security::amount($_POST['rate'] ?? 0);
		$months = Lemomiz_FD_Security::int($_POST['repayment_months'] ?? 0);
		$total = $amount + ($amount * $rate) / 100;
		$install = $months > 0 ? round($total / $months, 2) : 0;
		$start =
			isset($_POST['repayment_start']) && '' !== trim((string) $_POST['repayment_start'])
				? Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['repayment_start'])
				: Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['date'] ?? '');
		$end = $months > 0 ? gmdate('Y-m-d', strtotime($start . ' +' . $months . ' months -1 day')) : null;
		$data = [
			'loan_date' => Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['date'] ?? ''),
			'lender_type' => $lender_type,
			'lender_partner_key' => $partner_key ? $partner_key : null,
			'lender_name' => Lemomiz_FD_Security::text($_POST['lender_name'] ?? ''),
			'account_id' => self::valid_account($_POST['account_id'] ?? 0),
			'amount' => $amount,
			'loan_type' => Lemomiz_FD_Security::text($_POST['loan_type'] ?? ''),
			'rate' => $rate,
			'total_repayment' => $total,
			'repayment_months' => $months,
			'monthly_installment' => $install,
			'repayment_start' => $start,
			'repayment_end' => $end,
			'repayment_status' => Lemomiz_FD_Security::key_value(
				$_POST['repayment_status'] ?? '',
				['active', 'completed', 'paused'],
				'active'
			),
			'repayment_plan' => Lemomiz_FD_Security::textarea($_POST['repayment_plan'] ?? ''),
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
			'updated_at' => current_time('mysql')
		];
		$fmt = ['%s', '%s', '%s', '%s', '%d', '%f', '%s', '%f', '%f', '%d', '%f', '%s', '%s', '%s', '%s', '%s', '%s'];
		$data['icon'] = Lemomiz_FD_Security::key_value(
			$_POST['icon'] ?? '',
			array_keys(Lemomiz_FD_UI::commitment_icons()),
			''
		);
		$fmt[] = '%s';
		if ($id > 0) {
			$wpdb->update($table, $data, ['id' => $id], $fmt, ['%d']);
		} else {
			$data['created_by'] = get_current_user_id();
			$data['created_at'] = current_time('mysql');
			$fmt[] = '%d';
			$fmt[] = '%s';
			$wpdb->insert($table, $data, $fmt);
			$id = (int) $wpdb->insert_id;
		}
		self::recalc_loan_balance($id);
		self::generate_installments($id, true);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['id' => $id, 'message' => 'وام ذخیره شد. مبلغ کل، قسط ماهانه و اقساط محاسبه شدند.']);
	}
	private static function generate_installments($loan_id, $force = false) {
		global $wpdb;
		$loans = Lemomiz_FD_Database::table('loans');
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$existing = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$inst} WHERE loan_id = %d", $loan_id));
		if ($existing > 0 && !$force) {
			return;
		}
		$loan = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$loans} WHERE id = %d", $loan_id), ARRAY_A);
		if (!$loan) {
			return;
		}
		$months = (int) $loan['repayment_months'];
		$total = (float) $loan['total_repayment'];
		$start = $loan['repayment_start'] ? $loan['repayment_start'] : $loan['loan_date'];
		if ($force) {
			$wpdb->query($wpdb->prepare("DELETE FROM {$inst} WHERE loan_id = %d", $loan_id));
		}
		if ($months < 1 || $total <= 0 || !$start) {
			return;
		}
		$inst_a = round($total / $months, 2);
		[$sjy, $sjm] = Lemomiz_FD_Jalali::gregorian_to_jalali(
			substr($start, 0, 4),
			substr($start, 5, 2),
			substr($start, 8, 2)
		);
		$sjy = (int) $sjy;
		$sjm = (int) $sjm;
		for ($i = 1; $i <= $months; $i++) {
			$total_m = $sjm - 1 + ($i - 1);
			$tjy = $sjy + intdiv($total_m, 12);
			$tjm = ($total_m % 12) + 1;
			[$gy, $gm, $gd] = Lemomiz_FD_Jalali::jalali_to_gregorian($tjy, $tjm, 1);
			$due = sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
			$wpdb->insert(
				$inst,
				[
					'loan_id' => $loan_id,
					'installment_no' => $i,
					'due_date' => $due,
					'amount' => $inst_a,
					'status' => 'unpaid',
					'paid_amount' => 0,
					'created_at' => current_time('mysql'),
					'updated_at' => current_time('mysql')
				],
				['%d', '%d', '%s', '%f', '%s', '%f', '%s', '%s']
			);
		}
	}
	private static function loan_installment_regenerate() {
		$loan_id = Lemomiz_FD_Security::int($_POST['loan_id'] ?? 0);
		if ($loan_id <= 0) {
			wp_send_json_error(['message' => 'وام نامعتبر.'], 400);
		}
		self::generate_installments($loan_id, true);
		self::recalc_loan_balance($loan_id);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'اقساط بازسازی شدند (اقساط پرداخت‌شده حفظ شدند).']);
	}
	private static function loan_installment_pay() {
		global $wpdb;
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$inst} WHERE id = %d", $id), ARRAY_A);
		if (!$row) {
			wp_send_json_error(['message' => 'قسط یافت نشد.'], 404);
		}
		$paid_amount =
			isset($_POST['paid_amount']) && '' !== trim((string) $_POST['paid_amount'])
				? Lemomiz_FD_Security::amount($_POST['paid_amount'])
				: (float) $row['amount'];
		$paid_date =
			isset($_POST['paid_date']) && '' !== trim((string) $_POST['paid_date'])
				? Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['paid_date'])
				: current_time('Y-m-d');
		if (isset($_POST['account_id'])) {
			$acc = self::valid_account($_POST['account_id']);
		} else {
			$lt = Lemomiz_FD_Database::table('loans');
			$acc = self::valid_account(
				$wpdb->get_var($wpdb->prepare("SELECT account_id FROM {$lt} WHERE id = %d", (int) $row['loan_id']))
			);
		}
		$wpdb->update(
			$inst,
			[
				'status' => 'paid',
				'paid_amount' => $paid_amount,
				'paid_date' => $paid_date,
				'account_id' => $acc,
				'updated_at' => current_time('mysql')
			],
			['id' => $id],
			['%s', '%f', '%s', '%d', '%s'],
			['%d']
		);
		self::recalc_loan_balance((int) $row['loan_id']);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'قسط به‌عنوان پرداخت‌شده ثبت شد.']);
	}
	private static function loan_installment_unpay() {
		global $wpdb;
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$loan_id = (int) $wpdb->get_var($wpdb->prepare("SELECT loan_id FROM {$inst} WHERE id = %d", $id));
		$wpdb->update(
			$inst,
			[
				'status' => 'unpaid',
				'paid_amount' => 0,
				'paid_date' => null,
				'account_id' => null,
				'updated_at' => current_time('mysql')
			],
			['id' => $id],
			['%s', '%f', '%s', '%d', '%s'],
			['%d']
		);
		self::recalc_loan_balance($loan_id);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'قسط به حالت پرداخت‌نشده برگشت.']);
	}
	private static function monthly_settings_save() {
		$jy = Lemomiz_FD_Security::int($_POST['ms_jy'] ?? 0);
		$jm = Lemomiz_FD_Security::int($_POST['ms_jm'] ?? 0);
		if ($jy < 1300 || $jm < 1 || $jm > 12) {
			wp_send_json_error(['message' => 'ماه/سال نامعتبر.'], 400);
		}
		if (isset($_POST['salary'])) {
			$sal = [];
			foreach ((array) wp_unslash($_POST['salary']) as $pid => $v) {
				$sal[(string) (int) $pid] = Lemomiz_FD_Security::amount($v);
			}
		} else {
			$sal = (array) Lemomiz_FD_Monthly_Settings::get($jy, $jm)['salaries'];
		}
		Lemomiz_FD_Monthly_Settings::save($jy, $jm, [
			'salaries' => $sal,
			'reserve_production_percent' => Lemomiz_FD_Security::amount($_POST['reserve_production_percent'] ?? 25),
			'reserve_rnd_percent' => Lemomiz_FD_Security::amount($_POST['reserve_rnd_percent'] ?? 5),
			'reserve_growth_percent' => Lemomiz_FD_Security::amount($_POST['reserve_growth_percent'] ?? 10)
		]);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'تنظیمات ماه ذخیره شد.']);
	}
	private static function monthly_settings_delete() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$table = Lemomiz_FD_Database::table('monthly_settings');
		$wpdb->delete($table, ['id' => $id], ['%d']);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'تنظیم اختصاصی این ماه حذف شد؛ محاسبات به تنظیم قبلی/پیش‌فرض برمی‌گردد.']);
	}
	private static function gw_model_save() {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_models');
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$split_type = Lemomiz_FD_Security::key_value($_POST['split_type'] ?? 'equal', ['equal', 'custom'], 'equal');
		$custom = '';
		if ('custom' === $split_type && isset($_POST['custom_splits'])) {
			$parts = array_map('floatval', (array) wp_unslash($_POST['custom_splits']));
			$custom = wp_json_encode(array_values($parts));
		}
		$date_start =
			isset($_POST['date_start']) && '' !== trim((string) $_POST['date_start'])
				? Lemomiz_FD_Jalali::shamsi_input_to_gregorian(wp_unslash($_POST['date_start']))
				: null;
		$date_end =
			isset($_POST['date_end']) && '' !== trim((string) $_POST['date_end'])
				? Lemomiz_FD_Jalali::shamsi_input_to_gregorian(wp_unslash($_POST['date_end']))
				: null;
		if (!empty($_POST['no_end'])) {
			$date_end = null;
		}
		$gateway_id = sanitize_text_field(wp_unslash((string) ($_POST['gateway_id'] ?? '')));
		$account_id = Lemomiz_FD_Security::int($_POST['account_id'] ?? 0);
		$payment_type = Lemomiz_FD_Security::key_value(
			$_POST['payment_type'] ?? 'installment',
			['cash', 'installment'],
			'installment'
		);
		$keywords = Lemomiz_FD_Security::textarea($_POST['match_keywords'] ?? '');
		$is_active = !empty($_POST['is_active']) ? 1 : 0;
		$force = !empty($_POST['force']);
		if (!$force) {
			$overlaps = Lemomiz_FD_Gateway::find_overlapping_models(
				$id,
				$keywords . "\n" . $gateway_id,
				$payment_type,
				$date_start,
				$date_end,
				(bool) $is_active
			);
			if (!empty($overlaps)) {
				wp_send_json_error(
					[
						'code' => 'overlap',
						'overlaps' => $overlaps,
						'message' =>
							'هشدار تداخل بازه: این مدل با مدل‌های قسطیِ زیر در بازه‌ی زمانیِ مشترک هستند: ' .
							implode('، ', $overlaps) .
							'. برای جلوگیری از دوباره‌شماری، بهتر است بازه‌ها را جدا کنید یا یکی را غیرفعال کنید. اگر مطمئن‌اید، دوباره با تأیید ذخیره کنید.'
					],
					409
				);
			}
		}
		$mname = Lemomiz_FD_Security::text($_POST['name'] ?? '');
		if ('' === $mname && '' !== $gateway_id) {
			$gws = Lemomiz_FD_Gateway::site_gateways();
			$mname = isset($gws[$gateway_id]) ? $gws[$gateway_id] : $gateway_id;
		}
		$data = [
			'name' => $mname,
			'match_keywords' => $keywords,
			'gateway_id' => '' !== $gateway_id ? $gateway_id : null,
			'account_id' => $account_id > 0 ? $account_id : null,
			'payment_type' => $payment_type,
			'installment_count' => max(1, Lemomiz_FD_Security::int($_POST['installment_count'] ?? 1)),
			'fee_percent' => (float) str_replace(',', '', (string) ($_POST['fee_percent'] ?? 0)),
			'split_type' => $split_type,
			'custom_splits_json' => $custom,
			'interval_type' => Lemomiz_FD_Security::key_value(
				$_POST['interval_type'] ?? 'monthly',
				['monthly', 'days'],
				'monthly'
			),
			'interval_days' => max(1, Lemomiz_FD_Security::int($_POST['interval_days'] ?? 30)),
			'settlement_day' => max(1, min(31, Lemomiz_FD_Security::int($_POST['settlement_day'] ?? 1))),
			'start_type' => Lemomiz_FD_Security::key_value(
				$_POST['start_type'] ?? 'next_month',
				['same_month', 'next_month', 'after_days'],
				'next_month'
			),
			'start_after_days' => max(0, Lemomiz_FD_Security::int($_POST['start_after_days'] ?? 0)),
			'date_start' => $date_start,
			'date_end' => $date_end,
			'is_active' => $is_active,
			'updated_at' => current_time('mysql')
		];
		if ('cash' === $payment_type) {
			$data['installment_count'] = 1;
			$data['split_type'] = 'equal';
			$data['interval_type'] = 'days';
			$data['interval_days'] = 1;
			$data['start_type'] = 'after_days';
			$data['start_after_days'] = 0;
		}
		if ($id > 0) {
			$prev = Lemomiz_FD_Gateway::get_model($id);
			if ($prev && (int) $prev['account_id'] > 0 && (int) $prev['account_id'] !== (int) $account_id) {
				Lemomiz_FD_Gateway::pin_past_account($id, (int) $prev['account_id']);
			}
			$wpdb->update($t, $data, ['id' => $id], null, ['%d']);
		} else {
			$data['created_at'] = current_time('mysql');
			$wpdb->insert($t, $data);
			$id = (int) $wpdb->insert_id;
		}
		$built = Lemomiz_FD_Gateway::build_range_for_model($id);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success([
			'id' => $id,
			'message' =>
				'شرایط درگاه ذخیره شد' .
				($built ? ' و ' . Lemomiz_FD_Jalali::to_persian_digits($built) . ' سفارش خودکار خوانده شد' : '') .
				'. برای اعمال تغییر روی اقساطِ قبلاً ساخته‌شده، «بروزرسانی اقساط آینده» را بزنید.'
		]);
	}
	private static function gw_model_delete() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$t = Lemomiz_FD_Database::table('payment_models');
		$rec = Lemomiz_FD_Database::table('payment_receivables');
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$rec} WHERE payment_model_id = %d AND paid_status = 'unpaid' AND actual_paid_amount IS NULL",
				$id
			)
		);
		$wpdb->delete($t, ['id' => $id], ['%d']);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'مدل پرداخت حذف شد. اقساط دریافت‌نشده‌ی مرتبط نیز پاک شدند.']);
	}
	private static function gw_model_rebuild() {
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$done = Lemomiz_FD_Gateway::rebuild_future_for_model($id);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success([
			'message' =>
				'اقساط آینده و دریافت‌نشده بازسازی شد (' .
				Lemomiz_FD_Jalali::to_persian_digits($done) .
				' سفارش). اقساط دریافت‌شده تغییر نکردند.'
		]);
	}
	private static function gw_receivable_pay() {
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$amount = Lemomiz_FD_Security::amount($_POST['amount'] ?? 0);
		$gdate = Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['date'] ?? '');
		$note = Lemomiz_FD_Security::textarea($_POST['note'] ?? '');
		$acc = null;
		if (isset($_POST['account_id'])) {
			$acc = Lemomiz_FD_Security::int($_POST['account_id']);
			if ($acc > 0 && !self::valid_account($acc)) {
				wp_send_json_error(['message' => 'حساب نامعتبر است.'], 400);
			}
			$acc = max(0, $acc);
		}
		if (!Lemomiz_FD_Gateway::record_payment($id, $amount, $gdate, $note, $acc)) {
			wp_send_json_error(['message' => 'رکورد یافت نشد.'], 404);
		}
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'واریزی واقعی ثبت شد.']);
	}
	private static function gw_receivable_clear() {
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		Lemomiz_FD_Gateway::clear_payment($id);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'واریزی واقعی پاک شد؛ وضعیت به «دریافت نشده» برگشت.']);
	}
	private static function gw_order_assign() {
		$order_id = Lemomiz_FD_Security::int($_POST['order_id'] ?? 0);
		$model_id = Lemomiz_FD_Security::int($_POST['model_id'] ?? 0);
		$order = Lemomiz_FD_WooCommerce_Reader::get_order_basic($order_id);
		if (!$order) {
			wp_send_json_error(['message' => 'سفارش یافت نشد.'], 404);
		}
		$res = Lemomiz_FD_Gateway::build_for_order($order, $model_id, true);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'برنامه‌ی دریافت برای سفارش ساخته شد.', 'result' => $res]);
	}
	private static function gw_backfill() {
		$page = max(1, Lemomiz_FD_Security::int($_POST['page'] ?? 1));
		$per = 40;
		$built = 0;
		$exists = 0;
		$unmatched = 0;
		$orders = Lemomiz_FD_WooCommerce_Reader::get_orders_page($page, $per);
		$has_more = count($orders) === $per;
		foreach ($orders as $o) {
			$res = Lemomiz_FD_Gateway::build_for_order($o, 0, false);
			if ('built' === $res['status']) {
				$built++;
			} elseif ('exists' === $res['status']) {
				$exists++;
			} elseif ('unmatched' === $res['status']) {
				$unmatched++;
			}
		}
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success([
			'page' => $page,
			'has_more' => $has_more,
			'built' => $built,
			'exists' => $exists,
			'unmatched' => $unmatched,
			'message' => 'صفحه ' . Lemomiz_FD_Jalali::to_persian_digits($page) . ' پردازش شد.'
		]);
	}
	private static function gw_settlement_save() {
		$jy = Lemomiz_FD_Security::int($_POST['jy'] ?? 0);
		$jm = Lemomiz_FD_Security::int($_POST['jm'] ?? 0);
		$model_id = Lemomiz_FD_Security::int($_POST['model_id'] ?? 0);
		if ($jy <= 0 || $jm < 1 || $jm > 12 || $model_id <= 0) {
			wp_send_json_error(['message' => 'اطلاعات ماه یا مدل نامعتبر است.'], 400);
		}
		$status = Lemomiz_FD_Security::key_value(
			$_POST['settlement_status'] ?? 'settled',
			['unsettled', 'settled', 'mismatch', 'partial'],
			'settled'
		);
		$data = [
			'extra_transaction_fee' => Lemomiz_FD_Security::amount($_POST['extra_transaction_fee'] ?? 0),
			'actual_received_amount' =>
				isset($_POST['actual_received_amount']) && '' !== trim((string) $_POST['actual_received_amount'])
					? Lemomiz_FD_Security::amount($_POST['actual_received_amount'])
					: '',
			'actual_received_date' =>
				isset($_POST['actual_received_date']) && '' !== trim((string) $_POST['actual_received_date'])
					? Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['actual_received_date'])
					: null,
			'settlement_status' => $status,
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
			'account_id' => self::valid_account($_POST['account_id'] ?? 0)
		];
		if (!empty($_POST['account_id']) && null === $data['account_id']) {
			wp_send_json_error(['message' => 'حساب نامعتبر است.'], 400);
		}
		$id = Lemomiz_FD_Gateway::save_settlement($jy, $jm, $model_id, $data);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success([
			'id' => $id,
			'message' => 'تسویه‌ی ماهانه ثبت شد. اقساطِ همان ماه/درگاه به این تسویه وصل شدند.'
		]);
	}
	private static function gw_settlement_delete() {
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		Lemomiz_FD_Gateway::delete_settlement($id);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'تسویه‌ی ماهانه حذف شد و اقساطِ متصل آزاد شدند.']);
	}
	private static function loan_installment_save() {
		global $wpdb;
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$statuses = ['unpaid', 'paid', 'late', 'partial'];
		$data = [
			'due_date' => Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['due_date'] ?? ''),
			'amount' => Lemomiz_FD_Security::amount($_POST['amount'] ?? 0),
			'status' => Lemomiz_FD_Security::key_value($_POST['status'] ?? '', $statuses, 'unpaid'),
			'paid_amount' => Lemomiz_FD_Security::amount($_POST['paid_amount'] ?? 0),
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
			'updated_at' => current_time('mysql')
		];
		$data['paid_date'] =
			isset($_POST['paid_date']) && '' !== trim((string) $_POST['paid_date'])
				? Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['paid_date'])
				: null;
		$data['account_id'] = 'paid' === $data['status'] ? self::valid_account($_POST['account_id'] ?? 0) : null;
		$loan_id = (int) $wpdb->get_var($wpdb->prepare("SELECT loan_id FROM {$inst} WHERE id = %d", $id));
		$wpdb->update($inst, $data, ['id' => $id], ['%s', '%f', '%s', '%f', '%s', '%s', '%s', '%d'], ['%d']);
		self::recalc_loan_balance($loan_id);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'قسط به‌روزرسانی شد.']);
	}
	private static function loan_installment_delete() {
		global $wpdb;
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$loan_id = (int) $wpdb->get_var($wpdb->prepare("SELECT loan_id FROM {$inst} WHERE id = %d", $id));
		$wpdb->delete($inst, ['id' => $id], ['%d']);
		self::recalc_loan_balance($loan_id);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'قسط حذف شد.']);
	}
	private static function recalc_loan_balance($loan_id) {
		global $wpdb;
		$loans = Lemomiz_FD_Database::table('loans');
		$lpay = Lemomiz_FD_Database::table('loan_payments');
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$total = (float) $wpdb->get_var($wpdb->prepare("SELECT total_repayment FROM {$loans} WHERE id = %d", $loan_id));
		$paid_inst = (float) $wpdb->get_var(
			$wpdb->prepare("SELECT SUM(paid_amount) FROM {$inst} WHERE loan_id = %d AND status = 'paid'", $loan_id)
		);
		$paid_legacy = (float) $wpdb->get_var(
			$wpdb->prepare("SELECT SUM(amount) FROM {$lpay} WHERE loan_id = %d", $loan_id)
		);
		$paid = $paid_inst + $paid_legacy;
		$balance = max(0, $total - $paid);
		$status = $balance <= 0 && $total > 0 ? 'completed' : 'active';
		$wpdb->update(
			$loans,
			['repaid_amount' => $paid, 'balance' => $balance, 'repayment_status' => $status],
			['id' => $loan_id],
			['%f', '%f', '%s'],
			['%d']
		);
	}
	private static function loan_delete() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$loans = Lemomiz_FD_Database::table('loans');
		$lpay = Lemomiz_FD_Database::table('loan_payments');
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$wpdb->delete($loans, ['id' => $id], ['%d']);
		$wpdb->delete($lpay, ['loan_id' => $id], ['%d']);
		$wpdb->delete($inst, ['loan_id' => $id], ['%d']);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'وام و اقساط و ردیف‌های مرتبط حذف شد.']);
	}
	private static function loan_payment_save() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('loan_payments');
		$loan_id = Lemomiz_FD_Security::int($_POST['loan_id'] ?? 0);
		$amount = Lemomiz_FD_Security::amount($_POST['amount'] ?? 0);
		if ($loan_id <= 0 || $amount <= 0) {
			wp_send_json_error(['message' => 'وام و مبلغ قسط را درست وارد کنید.'], 400);
		}
		$wpdb->insert(
			$table,
			[
				'loan_id' => $loan_id,
				'payment_date' => Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['date'] ?? ''),
				'amount' => $amount,
				'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
				'created_by' => get_current_user_id(),
				'created_at' => current_time('mysql')
			],
			['%d', '%s', '%f', '%s', '%d', '%s']
		);
		self::recalc_loan_balance($loan_id);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'پرداخت قسط ثبت شد.']);
	}
	private static function loan_payment_delete() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$table = Lemomiz_FD_Database::table('loan_payments');
		$loan_id = (int) $wpdb->get_var($wpdb->prepare("SELECT loan_id FROM {$table} WHERE id = %d", $id));
		$wpdb->delete($table, ['id' => $id], ['%d']);
		if ($loan_id) {
			self::recalc_loan_balance($loan_id);
		}
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'پرداخت قسط حذف شد.']);
	}
	private static function product_cost_bulk_save() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('product_costs');
		$sel = array_values(array_unique((array) wp_unslash($_POST['items'] ?? [])));
		$titles = array_values((array) wp_unslash($_POST['cost_title'] ?? []));
		$amounts = array_values((array) wp_unslash($_POST['cost_amount'] ?? []));
		$items = [];
		$total = 0.0;
		foreach ($titles as $i => $tt) {
			$tt = sanitize_text_field((string) $tt);
			$am = (float) Lemomiz_FD_Security::amount($amounts[$i] ?? 0);
			if ('' === $tt && 0.0 === $am) {
				continue;
			}
			$items[] = ['title' => '' !== $tt ? $tt : 'بدون عنوان', 'amount' => $am];
			$total += $am;
		}
		if (empty($sel)) {
			wp_send_json_error(['message' => 'هیچ محصولی انتخاب نشده است.'], 400);
		}
		if (empty($items)) {
			wp_send_json_error(['message' => 'حداقل یک ردیف هزینه وارد کنید.'], 400);
		}
		$now = current_time('mysql');
		$n = 0;
		foreach ($sel as $one) {
			$parts = explode(':', (string) $one);
			$pid = (int) ($parts[0] ?? 0);
			$vid = (int) ($parts[1] ?? 0);
			if ($pid <= 0) {
				continue;
			}
			$key = $vid > 0 ? $vid : $pid;
			$existing = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE woo_product_id = %d", $key));
			$data = [
				'woo_product_id' => $key,
				'parent_product_id' => $pid,
				'cost_items_json' => wp_json_encode($items, JSON_UNESCAPED_UNICODE),
				'material_cost' => $total,
				'production_cost' => 0,
				'packaging_cost' => 0,
				'shipping_cost' => 0,
				'updated_at' => $now
			];
			if ($existing) {
				$wpdb->update($table, $data, ['id' => $existing]);
			} else {
				$data['created_by'] = get_current_user_id();
				$data['created_at'] = $now;
				$wpdb->insert($table, $data);
			}
			$n++;
		}
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success([
			'message' => 'هزینه‌ی تولید برای ' . Lemomiz_FD_Jalali::to_persian_digits($n) . ' مورد ثبت شد.'
		]);
	}
	private static function product_cost_save() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('product_costs');
		$pid = Lemomiz_FD_Security::int($_POST['woo_product_id'] ?? 0);
		$vid = Lemomiz_FD_Security::int($_POST['variation_id'] ?? 0);
		if ($pid <= 0) {
			wp_send_json_error(['message' => 'محصول نامعتبر.'], 400);
		}
		$key = $vid > 0 ? $vid : $pid;
		$titles = array_values((array) wp_unslash($_POST['cost_title'] ?? []));
		$amounts = array_values((array) wp_unslash($_POST['cost_amount'] ?? []));
		$items = [];
		$total = 0.0;
		foreach ($titles as $i => $tt) {
			$tt = sanitize_text_field((string) $tt);
			$am = (float) Lemomiz_FD_Security::amount($amounts[$i] ?? 0);
			if ('' === $tt && 0.0 === $am) {
				continue;
			}
			$items[] = ['title' => '' !== $tt ? $tt : 'بدون عنوان', 'amount' => $am];
			$total += $am;
		}
		$existing = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE woo_product_id = %d", $key));
		if (empty($items)) {
			if ($existing) {
				$wpdb->delete($table, ['id' => $existing], ['%d']);
			}
			Lemomiz_FD_Calculator::flush_all_cache();
			wp_send_json_success(['message' => 'هزینه‌ی واحد این محصول پاک شد.']);
		}
		$data = [
			'woo_product_id' => $key,
			'parent_product_id' => $pid,
			'cost_items_json' => wp_json_encode($items, JSON_UNESCAPED_UNICODE),
			'material_cost' => $total,
			'production_cost' => 0,
			'packaging_cost' => 0,
			'shipping_cost' => 0,
			'internal_note' => Lemomiz_FD_Security::textarea($_POST['internal_note'] ?? ''),
			'updated_at' => current_time('mysql')
		];
		if ($existing) {
			$wpdb->update($table, $data, ['id' => $existing]);
		} else {
			$data['created_by'] = get_current_user_id();
			$data['created_at'] = current_time('mysql');
			$wpdb->insert($table, $data);
		}
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'هزینه تولید واحد ذخیره شد: ' . Lemomiz_FD_Jalali::money($total)]);
	}
	private static function product_cost_delete() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$table = Lemomiz_FD_Database::table('product_costs');
		$wpdb->delete($table, ['id' => $id], ['%d']);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'رکورد هزینه محصول حذف شد.']);
	}
	private static function production_save() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('production');
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$stages = ['raw_material', 'preparation', 'conversion', 'packaging'];
		$stage = Lemomiz_FD_Security::key_value($_POST['stage'] ?? '', $stages, 'conversion');
		$srcs = array_keys(Lemomiz_FD_Calculator::production_sources());
		$pid = Lemomiz_FD_Security::int($_POST['woo_product_id'] ?? 0);
		$vid = Lemomiz_FD_Security::int($_POST['variation_id'] ?? 0);
		$qty = Lemomiz_FD_Security::int($_POST['produced_quantity'] ?? 0);
		$apply = !empty($_POST['apply_to_stock']) && '1' === (string) $_POST['apply_to_stock'];
		$stock_allowed = in_array($stage, ['conversion', 'packaging'], true);
		if ($apply && !$stock_allowed) {
			wp_send_json_error(
				[
					'message' =>
						'اعمال روی موجودی سایت فقط در مراحل «تبدیل به محصول نهایی» و «بسته‌بندی نهایی» مجاز است.'
				],
				400
			);
		}
		if ($apply && ($pid <= 0 || $qty <= 0)) {
			wp_send_json_error(['message' => 'برای اعمال روی موجودی، محصول و تعداد را درست وارد کنید.'], 400);
		}
		$stock_log_id = null;
		$old_stock = null;
		$new_stock = null;
		if ($apply) {
			$result = Lemomiz_FD_Stock_Manager::apply_production_to_stock(
				$pid,
				$vid,
				$qty,
				Lemomiz_FD_Security::textarea($_POST['note'] ?? '')
			);
			if (is_wp_error($result)) {
				wp_send_json_error(['message' => $result->get_error_message()], 400);
			}
			$stock_log_id = $result['stock_log_id'];
			$old_stock = $result['old_stock'];
			$new_stock = $result['new_stock'];
		}
		$data = [
			'stage' => $stage,
			'title' => Lemomiz_FD_Security::text($_POST['title'] ?? ''),
			'woo_product_id' => $pid > 0 ? $pid : null,
			'variation_id' => $vid > 0 ? $vid : null,
			'produced_quantity' => $qty,
			'unit' => Lemomiz_FD_Security::text($_POST['unit'] ?? ''),
			'production_date' => Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['date'] ?? ''),
			'cost' => Lemomiz_FD_Security::amount($_POST['cost'] ?? 0),
			'payment_source' => Lemomiz_FD_Security::key_value($_POST['payment_source'] ?? '', $srcs, 'business'),
			'stage_status' => Lemomiz_FD_Security::key_value(
				$_POST['stage_status'] ?? '',
				['pending', 'in_progress', 'done'],
				'done'
			),
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
			'updated_at' => current_time('mysql')
		];
		if ($id > 0) {
			$fmt = ['%s', '%s', '%d', '%d', '%d', '%s', '%s', '%f', '%s', '%s', '%s', '%s'];
			$wpdb->update($table, $data, ['id' => $id], $fmt, ['%d']);
		} else {
			$data['applied_to_stock'] = $apply ? 1 : 0;
			$data['stock_log_id'] = $stock_log_id;
			$data['created_by'] = get_current_user_id();
			$data['created_at'] = current_time('mysql');
			$fmt = ['%s', '%s', '%d', '%d', '%d', '%s', '%s', '%f', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s'];
			$wpdb->insert($table, $data, $fmt);
			$id = (int) $wpdb->insert_id;
		}
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success([
			'id' => $id,
			'message' => $apply
				? sprintf(
					'مرحله ثبت و موجودی سایت از %s به %s افزایش یافت.',
					number_format((int) $old_stock),
					number_format((int) $new_stock)
				)
				: 'مرحله تولید ثبت شد (بدون تغییر موجودی سایت).',
			'applied' => $apply
		]);
	}
	private static function production_delete() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('production');
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$revert = !empty($_POST['revert_stock']) && '1' === (string) $_POST['revert_stock'];
		$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);
		if (!$row) {
			wp_send_json_error(['message' => 'رکورد یافت نشد.'], 404);
		}
		$reverted = false;
		if (
			$revert &&
			(int) $row['applied_to_stock'] === 1 &&
			(int) $row['produced_quantity'] > 0 &&
			$row['woo_product_id']
		) {
			$res = Lemomiz_FD_Stock_Manager::revert_production_from_stock(
				(int) $row['woo_product_id'],
				(int) $row['variation_id'],
				(int) $row['produced_quantity'],
				'حذف رکورد تولید #' . $id
			);
			if (is_wp_error($res)) {
				wp_send_json_error(['message' => $res->get_error_message()], 400);
			}
			$reverted = true;
		}
		$wpdb->delete($table, ['id' => $id], ['%d']);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success([
			'message' => $reverted
				? 'رکورد تولید حذف و موجودی سایت به حالت قبل برگشت.'
				: 'رکورد تولید حذف شد (موجودی سایت تغییر نکرد).'
		]);
	}
	private static function customer_source_save() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('customer_meta');
		$key = Lemomiz_FD_Security::text($_POST['customer_key'] ?? '');
		if ('' === $key) {
			wp_send_json_error(['message' => 'شناسه مشتری نامعتبر است.'], 400);
		}
		$src = Lemomiz_FD_Security::text($_POST['acquisition_source'] ?? '');
		$note = Lemomiz_FD_Security::textarea($_POST['note'] ?? '');
		$existing = $wpdb->get_var(
			$wpdb->prepare("SELECT id FROM {$table} WHERE customer_key = %s AND order_id IS NULL", $key)
		);
		if ($existing) {
			$wpdb->update(
				$table,
				['acquisition_source' => $src, 'note' => $note, 'updated_at' => current_time('mysql')],
				['id' => (int) $existing],
				['%s', '%s', '%s'],
				['%d']
			);
		} else {
			$wpdb->insert(
				$table,
				[
					'customer_key' => $key,
					'order_id' => null,
					'acquisition_source' => $src,
					'note' => $note,
					'created_by' => get_current_user_id(),
					'created_at' => current_time('mysql'),
					'updated_at' => current_time('mysql')
				],
				['%s', '%d', '%s', '%s', '%d', '%s', '%s']
			);
		}
		delete_transient('lemomiz_fd_customers_cache');
		wp_send_json_success(['message' => 'منبع جذب مشتری ذخیره شد.']);
	}
	private static function settings_save() {
		$num_keys = ['reserve_production_pct', 'reserve_rnd_pct', 'reserve_growth_pct'];
		foreach ($num_keys as $k) {
			if (isset($_POST[$k])) {
				Lemomiz_FD_Settings::set($k, Lemomiz_FD_Security::amount($_POST[$k]));
			}
		}
		if (isset($_POST['roles_submitted'])) {
			$roles = [];
			foreach ((array) wp_unslash($_POST['roles'] ?? []) as $r) {
				$r = sanitize_text_field((string) $r);
				if ('' !== $r && !in_array($r, $roles, true)) {
					$roles[] = $r;
				}
			}
			Lemomiz_FD_Settings::set('personnel_roles', wp_json_encode($roles, JSON_UNESCAPED_UNICODE));
		}
		if (isset($_POST['cats_submitted'])) {
			global $wpdb;
			$old = array_keys(Lemomiz_FD_Calculator::expense_categories());
			$keys = array_values((array) wp_unslash($_POST['cat_key'] ?? []));
			$labels = array_values((array) wp_unslash($_POST['cat_label'] ?? []));
			$types = array_values((array) wp_unslash($_POST['cat_type'] ?? []));
			$rows = [];
			$seen = [];
			foreach ($labels as $i => $lb) {
				$lb = sanitize_text_field((string) $lb);
				if ('' === $lb) {
					continue;
				}
				$k = sanitize_key((string) ($keys[$i] ?? ''));
				if ('' === $k || isset($seen[$k])) {
					$k = 'c' . substr(md5($lb . microtime() . $i), 0, 8);
				}
				$seen[$k] = true;
				if (in_array($k, Lemomiz_FD_Calculator::fixed_categories(), true)) {
					foreach (Lemomiz_FD_Calculator::default_category_rows() as $dr) {
						if ($dr['key'] === $k) {
							$lb = $dr['label'];
						}
					}
				}
				$rows[] = [
					'key' => $k,
					'label' => $lb,
					'type' => 'direct' === ($types[$i] ?? '') ? 'direct' : 'operating'
				];
			}
			foreach (Lemomiz_FD_Calculator::default_category_rows() as $dr) {
				if (
					in_array($dr['key'], Lemomiz_FD_Calculator::locked_categories(), true) &&
					!isset($seen[$dr['key']])
				) {
					$rows[] = $dr;
					$seen[$dr['key']] = true;
				}
			}
			Lemomiz_FD_Settings::set('expense_categories', wp_json_encode($rows, JSON_UNESCAPED_UNICODE));
			Lemomiz_FD_Calculator::reset_category_cache();
			$removed = array_values(array_diff($old, array_keys($seen)));
			if (!empty($removed)) {
				$ex = Lemomiz_FD_Database::table('expenses');
				$ph = implode(',', array_fill(0, count($removed), '%s'));
				$wpdb->query($wpdb->prepare("UPDATE {$ex} SET category = 'other' WHERE category IN ({$ph})", $removed));
			}
			Lemomiz_FD_Calculator::flush_all_cache();
		}
		if (isset($_POST['logo_id'])) {
			Lemomiz_FD_Settings::set('logo_id', Lemomiz_FD_Security::int($_POST['logo_id']));
		}
		if (isset($_POST['valid_order_statuses'])) {
			Lemomiz_FD_Settings::set('valid_order_statuses', Lemomiz_FD_Security::text($_POST['valid_order_statuses']));
		}
		if (isset($_POST['currency_label'])) {
			Lemomiz_FD_Settings::set('currency_label', Lemomiz_FD_Security::text($_POST['currency_label']));
		}
		foreach (
			[
				'sender_name',
				'sender_phone',
				'sender_city',
				'sender_postcode',
				'sender_web',
				'sender_sapost',
				'sender_national_id',
				'sender_messenger',
				'invoice_seller_name',
				'invoice_seller_nid',
				'invoice_seller_eco',
				'invoice_seller_reg',
				'invoice_seller_postcode',
				'invoice_prefix'
			]
			as $sk
		) {
			if (isset($_POST[$sk])) {
				Lemomiz_FD_Settings::set($sk, Lemomiz_FD_Security::text($_POST[$sk]));
			}
		}
		foreach (['sender_address', 'sender_note', 'invoice_note'] as $sk) {
			if (isset($_POST[$sk])) {
				Lemomiz_FD_Settings::set($sk, Lemomiz_FD_Security::textarea($_POST[$sk]));
			}
		}
		if (isset($_POST['calc_basis'])) {
			Lemomiz_FD_Settings::set(
				'calc_basis',
				Lemomiz_FD_Security::key_value($_POST['calc_basis'], ['cash', 'registered'], 'cash')
			);
		}
		if (isset($_POST['capability']) && current_user_can('manage_options')) {
			$cap = sanitize_key(wp_unslash($_POST['capability']));
			$low = false;
			foreach (['subscriber', 'customer', 'contributor'] as $rn) {
				$role = get_role($rn);
				if ($role && $role->has_cap($cap)) {
					$low = true;
				}
			}
			if ($cap && !$low && current_user_can($cap)) {
				update_option('lemomiz_fd_capability', $cap, false);
			} elseif ($cap) {
				wp_send_json_error(
					[
						'message' =>
							'این سطح دسترسی امن نیست؛ کاربران عادی یا مشتریان هم آن را دارند (یا خودتان ندارید).'
					],
					400
				);
			}
		}
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'تنظیمات ذخیره شد.']);
	}
	private static function refresh_report() {
		$jy = Lemomiz_FD_Security::int($_POST['jy'] ?? 0);
		$jm = Lemomiz_FD_Security::int($_POST['jm'] ?? 0);
		if ($jy && $jm) {
			Lemomiz_FD_Calculator::flush_cache($jy, $jm);
		} else {
			Lemomiz_FD_Calculator::flush_all_cache();
		}
		wp_send_json_success(['message' => 'کش پاک شد. اطلاعات بروزرسانی می‌شود.']);
	}
	private static function opt_date($key) {
		$v = isset($_POST[$key]) ? trim((string) wp_unslash($_POST[$key])) : '';
		return '' !== $v ? Lemomiz_FD_Jalali::shamsi_input_to_gregorian($v) : null;
	}
	private static function upsert($table_key, $id, $data) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table($table_key);
		$data['updated_at'] = current_time('mysql');
		if ($id > 0) {
			$wpdb->update($t, $data, ['id' => (int) $id]);
			return (int) $id;
		}
		$data['created_at'] = current_time('mysql');
		$wpdb->insert($t, $data);
		return (int) $wpdb->insert_id;
	}
	private static function personnel_save() {
		$name = Lemomiz_FD_Security::text($_POST['full_name'] ?? '');
		if ('' === $name) {
			wp_send_json_error(['message' => 'نام فرد را وارد کنید.'], 400);
		}
		$sp_raw = sanitize_key((string) wp_unslash($_POST['space_id'] ?? ''));
		$space_id = null;
		if ((int) $sp_raw > 0 && (int) $sp_raw !== Lemomiz_FD_Finspace::business_space_id()) {
			$space_id = (int) $sp_raw;
		} else {
			$space_id = Lemomiz_FD_Finspace::create_personal_space($name);
		}
		$id = self::upsert('personnel', Lemomiz_FD_Security::int($_POST['id'] ?? 0), [
			'full_name' => $name,
			'role' => Lemomiz_FD_Security::text($_POST['role'] ?? ''),
			'monthly_salary' => Lemomiz_FD_Security::amount($_POST['monthly_salary'] ?? 0),
			'start_date' => self::opt_date('start_date'),
			'end_date' => self::opt_date('end_date'),
			'space_id' => $space_id,
			'is_active' => !empty($_POST['is_active']) ? 1 : 0,
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? '')
		]);
		if ($space_id) {
			global $wpdb;
			$wpdb->update(
				Lemomiz_FD_Database::table('fin_spaces'),
				[
					'name' => $name,
					'is_active' => !empty($_POST['is_active']) ? 1 : 0,
					'updated_at' => current_time('mysql')
				],
				['id' => (int) $space_id]
			);
		}
		Lemomiz_FD_Personnel::flush();
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['id' => $id, 'message' => 'اطلاعات عضو ذخیره شد.']);
	}
	private static function personnel_delete() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$pt = Lemomiz_FD_Database::table('personnel');
		$sid = (int) $wpdb->get_var($wpdb->prepare("SELECT space_id FROM {$pt} WHERE id = %d", $id));
		$wpdb->delete(Lemomiz_FD_Database::table('personnel_payments'), ['personnel_id' => $id], ['%d']);
		if ($sid && $sid !== Lemomiz_FD_Finspace::business_space_id()) {
			self::retire_space($sid);
		}
		$wpdb->delete(Lemomiz_FD_Database::table('personnel'), ['id' => $id], ['%d']);
		Lemomiz_FD_Personnel::flush();
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'عضو حذف شد.']);
	}
	private static function retire_space($sid) {
		global $wpdb;
		$ta = Lemomiz_FD_Database::table('fin_accounts');
		$keep = 0;
		foreach ((array) $wpdb->get_col($wpdb->prepare("SELECT id FROM {$ta} WHERE space_id = %d", $sid)) as $aid) {
			$used = 0;
			foreach (
				[
					['expenses', 'account_id'],
					['personnel_payments', 'account_id'],
					['personnel_payments', 'to_account_id'],
					['fin_tx', 'account_id'],
					['fin_tx', 'to_account_id'],
					['payment_models', 'account_id'],
					['payment_receivables', 'account_id']
				]
				as $u
			) {
				$t = Lemomiz_FD_Database::table($u[0]);
				$used += (int) $wpdb->get_var(
					$wpdb->prepare("SELECT COUNT(*) FROM {$t} WHERE {$u[1]} = %d", (int) $aid)
				);
			}
			if ($used) {
				$keep++;
				$wpdb->update($ta, ['is_active' => 0], ['id' => (int) $aid]);
			} else {
				$wpdb->delete($ta, ['id' => (int) $aid]);
			}
		}
		if ($keep) {
			$wpdb->update(Lemomiz_FD_Database::table('fin_spaces'), ['is_active' => 0], ['id' => (int) $sid]);
		} else {
			$wpdb->delete(Lemomiz_FD_Database::table('fin_spaces'), ['id' => (int) $sid]);
		}
	}
	private static function salary_grid_save() {
		$jy = Lemomiz_FD_Security::int($_POST['jy'] ?? 0);
		if ($jy < 1300 || $jy > 1500) {
			wp_send_json_error(['message' => 'سال نامعتبر است.'], 400);
		}
		$grid = [];
		foreach ($_POST as $k => $v) {
			if (preg_match('/^sal_(\d+)_(\d{1,2})$/', (string) $k, $mm) && (int) $mm[2] >= 1 && (int) $mm[2] <= 12) {
				$grid[(int) $mm[2]][(string) (int) $mm[1]] = Lemomiz_FD_Security::amount(wp_unslash((string) $v));
			}
		}
		if (!$grid) {
			wp_send_json_error(['message' => 'داده‌ای برای ذخیره نیست.'], 400);
		}
		for ($m = 1; $m <= 12; $m++) {
			if (empty($grid[$m])) {
				continue;
			}
			$eff = Lemomiz_FD_Monthly_Settings::get($jy, $m);
			$ex = Lemomiz_FD_Monthly_Settings::get_exact($jy, $m);
			$sal =
				$ex && !empty($ex['salaries_json']) && is_array(json_decode($ex['salaries_json'], true))
					? json_decode($ex['salaries_json'], true)
					: (array) $eff['salaries'];
			foreach ($grid[$m] as $pid => $amt) {
				$sal[$pid] = $amt;
			}
			Lemomiz_FD_Monthly_Settings::save($jy, $m, [
				'salaries' => $sal,
				'reserve_production_percent' => $eff['reserve_production_percent'],
				'reserve_rnd_percent' => $eff['reserve_rnd_percent'],
				'reserve_growth_percent' => $eff['reserve_growth_percent']
			]);
		}
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'حقوق سال ' . Lemomiz_FD_Jalali::to_persian_digits($jy) . ' ذخیره شد.']);
	}
	private static function personnel_pay_save() {
		$pid = Lemomiz_FD_Security::int($_POST['personnel_id'] ?? 0);
		$jy = Lemomiz_FD_Security::int($_POST['pay_jy'] ?? 0);
		$jm = Lemomiz_FD_Security::int($_POST['pay_jm'] ?? 0);
		$amt = Lemomiz_FD_Security::amount($_POST['amount'] ?? 0);
		if ($pid <= 0 || $jy < 1300 || $jm < 1 || $jm > 12 || $amt <= 0) {
			wp_send_json_error(['message' => 'فرد، ماه حقوق و مبلغ را درست وارد کنید.'], 400);
		}
		$acc = Lemomiz_FD_Security::int($_POST['account_id'] ?? 0);
		$to = Lemomiz_FD_Security::int($_POST['to_account_id'] ?? 0);
		if ($to > 0 && $to === $acc) {
			wp_send_json_error(['message' => 'حساب مبدأ و مقصد حقوق نمی‌توانند یکی باشند.'], 400);
		}
		$id = self::upsert('personnel_payments', Lemomiz_FD_Security::int($_POST['id'] ?? 0), [
			'personnel_id' => $pid,
			'jalali_year' => $jy,
			'jalali_month' => $jm,
			'pay_date' => Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['pay_date'] ?? ''),
			'amount' => $amt,
			'account_id' => $acc > 0 ? $acc : null,
			'to_account_id' => $to > 0 ? $to : null,
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
			'created_by' => get_current_user_id()
		]);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['id' => $id, 'message' => 'پرداخت حقوق ثبت شد.']);
	}
	private static function personnel_pay_delete() {
		global $wpdb;
		$wpdb->delete(
			Lemomiz_FD_Database::table('personnel_payments'),
			['id' => Lemomiz_FD_Security::int($_POST['id'] ?? 0)],
			['%d']
		);
		Lemomiz_FD_Calculator::flush_all_cache();
		wp_send_json_success(['message' => 'پرداخت حذف شد.']);
	}
	private static function fin_space_save() {
		$name = Lemomiz_FD_Security::text($_POST['name'] ?? '');
		$sid = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		if ('' === $name) {
			wp_send_json_error(['message' => 'نام را وارد کنید.'], 400);
		}
		if ($sid > 0 && $sid === Lemomiz_FD_Finspace::business_space_id()) {
			self::upsert('fin_spaces', $sid, [
				'name' => $name,
				'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
				'space_type' => 'business',
				'is_active' => 1
			]);
			wp_send_json_success(['id' => $sid, 'message' => 'نام کسب‌وکار ذخیره شد.']);
		}
		$id = self::upsert('fin_spaces', Lemomiz_FD_Security::int($_POST['id'] ?? 0), [
			'name' => $name,
			'space_type' => Lemomiz_FD_Security::key_value(
				$_POST['space_type'] ?? '',
				array_keys(Lemomiz_FD_Finspace::user_space_types()),
				'personal'
			),
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
			'is_active' => !empty($_POST['is_active']) ? 1 : 0
		]);
		wp_send_json_success(['id' => $id, 'message' => 'فضای مالی ذخیره شد.']);
	}
	private static function fin_space_delete() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		if ($id === Lemomiz_FD_Finspace::business_space_id()) {
			wp_send_json_error(['message' => 'فضای کسب‌وکار قابل حذف نیست.'], 400);
		}
		$ta = Lemomiz_FD_Database::table('fin_accounts');
		if ((int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$ta} WHERE space_id = %d", $id)) > 0) {
			wp_send_json_error(
				['message' => 'این فضا حساب دارد؛ ابتدا حساب‌هایش را حذف یا به فضای دیگری منتقل کنید.'],
				400
			);
		}
		$wpdb->delete(Lemomiz_FD_Database::table('fin_spaces'), ['id' => $id], ['%d']);
		wp_send_json_success(['message' => 'فضا حذف شد.']);
	}
	private static function fin_account_save() {
		$name = Lemomiz_FD_Security::text($_POST['name'] ?? '');
		$sid = Lemomiz_FD_Security::int($_POST['space_id'] ?? 0);
		if ('' === $name || $sid <= 0) {
			wp_send_json_error(['message' => 'نام حساب و فضای آن را مشخص کنید.'], 400);
		}
		$eid = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		if ($eid > 0) {
			foreach (Lemomiz_FD_Finspace::accounts() as $ea) {
				if ((int) $ea['id'] === $eid && (int) $ea['space_id'] !== $sid) {
					$mv = Lemomiz_FD_Finspace::move_account($eid, $sid);
					if (true !== $mv) {
						wp_send_json_error(['message' => $mv], 400);
					}
				}
			}
		}
		$id = self::upsert('fin_accounts', Lemomiz_FD_Security::int($_POST['id'] ?? 0), [
			'space_id' => $sid,
			'name' => $name,
			'account_type' => Lemomiz_FD_Security::key_value(
				$_POST['account_type'] ?? '',
				array_keys(Lemomiz_FD_Finspace::account_types()),
				'bank'
			),
			'bank_name' => Lemomiz_FD_Security::text($_POST['bank_name'] ?? ''),
			'opening_balance' => Lemomiz_FD_Security::amount($_POST['opening_balance'] ?? 0),
			'opening_date' => self::opt_date('opening_date'),
			'is_active' =>
				!empty($_POST['is_active']) ||
				(Lemomiz_FD_Security::int($_POST['id'] ?? 0) > 0 &&
					Lemomiz_FD_Security::int($_POST['id'] ?? 0) === (int) Lemomiz_FD_Finspace::default_account_id())
					? 1
					: 0,
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? '')
		]);
		wp_send_json_success(['id' => $id, 'message' => 'حساب ذخیره شد.']);
	}
	private static function fin_account_move() {
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		$to = Lemomiz_FD_Security::int($_POST['to_space_id'] ?? 0);
		if ($id <= 0 || $to <= 0) {
			wp_send_json_error(['message' => 'حساب و مقصد انتقال را انتخاب کنید.'], 400);
		}
		$r = Lemomiz_FD_Finspace::move_account($id, $to);
		if (true !== $r) {
			wp_send_json_error(['message' => $r], 400);
		}
		$name = '';
		foreach (Lemomiz_FD_Finspace::spaces() as $sp) {
			if ((int) $sp['id'] === $to) {
				$name = (string) $sp['name'];
			}
		}
		wp_send_json_success(['message' => 'حساب با همه‌ی گردش و تسویه‌هایش به «' . $name . '» منتقل شد.']);
	}
	private static function fin_account_delete() {
		global $wpdb;
		$id = Lemomiz_FD_Security::int($_POST['id'] ?? 0);
		if ($id > 0 && $id === (int) Lemomiz_FD_Finspace::default_account_id()) {
			wp_send_json_error(['message' => 'حساب پیش‌فرض کسب‌وکار قابل حذف نیست؛ فقط ویرایش می‌شود.'], 400);
		}
		$used = 0;
		foreach (
			[
				['expenses', 'account_id'],
				['personnel_payments', 'account_id'],
				['personnel_payments', 'to_account_id'],
				['fin_tx', 'account_id'],
				['fin_tx', 'to_account_id'],
				['payment_models', 'account_id']
			]
			as $u
		) {
			$t = Lemomiz_FD_Database::table($u[0]);
			$used += (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t} WHERE {$u[1]} = %d", $id));
		}
		if ($used > 0) {
			$wpdb->update(Lemomiz_FD_Database::table('fin_accounts'), ['is_active' => 0], ['id' => $id]);
			wp_send_json_success([
				'message' => 'این حساب در تراکنش‌ها استفاده شده؛ به‌جای حذف، غیرفعال شد تا گردش آن حفظ شود.'
			]);
		}
		$wpdb->delete(Lemomiz_FD_Database::table('fin_accounts'), ['id' => $id], ['%d']);
		wp_send_json_success(['message' => 'حساب حذف شد.']);
	}
	private static function fin_tx_save() {
		$type = Lemomiz_FD_Security::key_value(
			$_POST['tx_type'] ?? '',
			array_keys(Lemomiz_FD_Finspace::tx_types()),
			'deposit'
		);
		$acc = Lemomiz_FD_Security::int($_POST['account_id'] ?? 0);
		$to = Lemomiz_FD_Security::int($_POST['to_account_id'] ?? 0);
		$amt = Lemomiz_FD_Security::amount($_POST['amount'] ?? 0);
		if ($acc <= 0 || $amt <= 0) {
			wp_send_json_error(['message' => 'حساب و مبلغ را وارد کنید.'], 400);
		}
		if ('transfer' === $type && ($to <= 0 || $to === $acc)) {
			wp_send_json_error(['message' => 'برای انتقال، حساب مقصدِ متفاوت انتخاب کنید.'], 400);
		}
		$purpose = null;
		$person_id = null;
		$loan_id = null;
		$purposes = Lemomiz_FD_Finspace::tx_purposes();
		$p_raw = sanitize_key((string) wp_unslash($_POST['purpose'] ?? ''));
		if ('transfer' !== $type && '' !== $p_raw) {
			if (!isset($purposes[$type][$p_raw])) {
				wp_send_json_error(['message' => 'گزینه‌ی «بابت» برای این نوع تراکنش معتبر نیست.'], 400);
			}
			$purpose = $p_raw;
			$link = Lemomiz_FD_Finspace::tx_purpose_link($purpose);
			global $wpdb;
			if ('person' === $link) {
				$person_id = Lemomiz_FD_Security::int($_POST['person_id'] ?? 0);
				if (
					$person_id <= 0 ||
					!$wpdb->get_var(
						$wpdb->prepare(
							'SELECT id FROM ' . Lemomiz_FD_Database::table('personnel') . ' WHERE id = %d',
							$person_id
						)
					)
				) {
					wp_send_json_error(['message' => 'شخص مربوط به این تراکنش را انتخاب کنید.'], 400);
				}
			} elseif ('loan' === $link) {
				$loan_id = Lemomiz_FD_Security::int($_POST['loan_id'] ?? 0);
				if (
					$loan_id <= 0 ||
					!$wpdb->get_var(
						$wpdb->prepare(
							'SELECT id FROM ' . Lemomiz_FD_Database::table('loans') . ' WHERE id = %d',
							$loan_id
						)
					)
				) {
					wp_send_json_error(['message' => 'وام مربوط به این واریز را انتخاب کنید.'], 400);
				}
			}
		}
		$id = self::upsert('fin_tx', Lemomiz_FD_Security::int($_POST['id'] ?? 0), [
			'tx_date' => Lemomiz_FD_Jalali::shamsi_input_to_gregorian($_POST['tx_date'] ?? ''),
			'tx_type' => $type,
			'account_id' => $acc,
			'to_account_id' => 'transfer' === $type ? $to : null,
			'amount' => $amt,
			'title' => Lemomiz_FD_Security::text($_POST['title'] ?? ''),
			'note' => Lemomiz_FD_Security::textarea($_POST['note'] ?? ''),
			'purpose' => $purpose,
			'person_id' => $person_id,
			'loan_id' => $loan_id,
			'created_by' => get_current_user_id()
		]);
		wp_send_json_success(['id' => $id, 'message' => 'تراکنش حساب ثبت شد.']);
	}
	private static function fin_tx_delete() {
		global $wpdb;
		$wpdb->delete(
			Lemomiz_FD_Database::table('fin_tx'),
			['id' => Lemomiz_FD_Security::int($_POST['id'] ?? 0)],
			['%d']
		);
		wp_send_json_success(['message' => 'تراکنش حذف شد.']);
	}
	private static function api_settings_save() {
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => 'فقط مدیر کل سایت می‌تواند تنظیمات API را تغییر دهد.'], 403);
		}
		$enabled = !empty($_POST['api_enabled']) && '0' !== (string) $_POST['api_enabled'];
		$raw = isset($_POST['api_allowed_ips']) ? sanitize_textarea_field(wp_unslash($_POST['api_allowed_ips'])) : '';
		$ips = [];
		$bad = [];
		foreach (preg_split('/[\r\n,]+/', $raw) as $line) {
			$line = trim($line);
			if ('' === $line) {
				continue;
			}
			if (false === filter_var($line, FILTER_VALIDATE_IP)) {
				$bad[] = $line;
			} else {
				$ips[] = $line;
			}
		}
		if (!empty($bad)) {
			wp_send_json_error(['message' => 'IP نامعتبر: ' . implode('، ', array_slice($bad, 0, 3))], 400);
		}
		if ($enabled && '' === Lemomiz_FD_Api::key_id()) {
			wp_send_json_error(['message' => 'برای روشن کردن API ابتدا «ساخت کلید جدید» را بزنید.'], 400);
		}
		Lemomiz_FD_Api::save_settings($enabled, array_values(array_unique($ips)));
		wp_send_json_success([
			'message' => $enabled ? 'API روشن شد و تنظیمات ذخیره شد.' : 'تنظیمات ذخیره شد؛ API خاموش است.'
		]);
	}
	private static function api_key_rotate() {
		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => 'فقط مدیر کل سایت می‌تواند کلید API بسازد.'], 403);
		}
		$k = Lemomiz_FD_Api::rotate_key();
		wp_send_json_success([
			'message' => 'کلید جدید ساخته شد؛ کلید قبلی دیگر کار نمی‌کند.',
			'key_id' => $k['key_id'],
			'secret' => $k['secret'],
			'hint' => substr($k['secret'], -4)
		]);
	}
}
