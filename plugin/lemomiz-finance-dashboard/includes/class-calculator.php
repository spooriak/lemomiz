<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Calculator {
	const CACHE_PREFIX = 'lemomiz_fd_report_v18_';
	const CACHE_PREFIX_Y = 'lemomiz_fd_year_v18_';
	const CACHE_TTL = HOUR_IN_SECONDS * 12;
	public static $direct_categories = ['production', 'packaging', 'shipping', 'raw_material'];
	public static $operating_categories = [
		'transaction_fee',
		'advertising',
		'tools',
		'rnd',
		'salary',
		'website',
		'content',
		'support',
		'other'
	];
	public static function default_category_rows() {
		$d = [
			['general', 'هزینه', 'operating'],
			['production', 'تولید', 'direct'],
			['packaging', 'بسته‌بندی', 'direct'],
			['shipping', 'ارسال', 'direct'],
			['raw_material', 'مواد اولیه', 'direct'],
			['advertising', 'تبلیغات', 'operating'],
			['tools', 'ابزار و تجهیزات', 'operating'],
			['rnd', 'تحقیق و توسعه', 'operating'],
			['salary', 'حقوق و دستمزد کارکنان', 'operating'],
			['website', 'سایت', 'operating'],
			['content', 'تولید محتوا', 'operating'],
			['support', 'پشتیبانی', 'operating'],
			['transaction_fee', 'کارمزد تراکنش بانکی', 'operating'],
			['partner_legacy', 'منتقل‌شده از حساب شرکا', 'operating'],
			['other', 'سایر', 'operating']
		];
		$out = [];
		foreach ($d as $r) {
			$out[] = ['key' => $r[0], 'label' => $r[1], 'type' => $r[2]];
		}
		return $out;
	}
	public static function locked_categories() {
		return ['general', 'salary', 'other', 'transaction_fee'];
	}
	public static function fixed_categories() {
		return ['general', 'salary'];
	}
	private static $cat_rows = null;
	public static function reset_category_cache() {
		self::$cat_rows = null;
	}
	public static function category_rows() {
		if (null !== self::$cat_rows) {
			return self::$cat_rows;
		}
		$raw = (string) Lemomiz_FD_Settings::get('expense_categories', '');
		$rows = '' !== $raw ? json_decode($raw, true) : null;
		if (!is_array($rows) || empty($rows)) {
			$rows = self::default_category_rows();
		}
		$out = [];
		foreach ($rows as $r) {
			$k = isset($r['key']) ? sanitize_key($r['key']) : '';
			if ('' === $k || isset($out[$k])) {
				continue;
			}
			$out[$k] = [
				'key' => $k,
				'label' => isset($r['label']) && '' !== $r['label'] ? (string) $r['label'] : $k,
				'type' => isset($r['type']) && 'direct' === $r['type'] ? 'direct' : 'operating'
			];
		}
		foreach (self::default_category_rows() as $dr) {
			if (in_array($dr['key'], self::locked_categories(), true) && !isset($out[$dr['key']])) {
				$out[$dr['key']] = $dr;
			}
		}
		$first = [];
		foreach (self::default_category_rows() as $dr) {
			if (in_array($dr['key'], self::fixed_categories(), true) && isset($out[$dr['key']])) {
				$out[$dr['key']]['label'] = $dr['label'];
				$first[$dr['key']] = $out[$dr['key']];
				unset($out[$dr['key']]);
			}
		}
		self::$cat_rows = array_values($first + $out);
		return self::$cat_rows;
	}
	public static function expense_categories() {
		$o = [];
		foreach (self::category_rows() as $r) {
			$o[$r['key']] = $r['label'];
		}
		return $o;
	}
	public static function direct_category_keys() {
		$o = [];
		foreach (self::category_rows() as $r) {
			if ('direct' === $r['type']) {
				$o[] = $r['key'];
			}
		}
		return $o;
	}
	public static function operating_category_keys() {
		return array_values(array_diff(array_keys(self::expense_categories()), self::direct_category_keys()));
	}
	public static function payment_sources() {
		return [
			'business' => 'حساب جاری کسب‌وکار',
			'reserve_production' => 'ذخیره تولید مجدد',
			'reserve_rnd' => 'ذخیره تحقیق و توسعه',
			'reserve_growth' => 'ذخیره رشد کسب‌وکار',
			'loan' => 'وام / سرمایه دریافتی',
			'partner' => 'از جیب شریک',
			'other' => 'سایر'
		];
	}
	public static function production_sources() {
		return [
			'business' => 'حساب جاری کسب‌وکار',
			'reserve_production' => 'ذخیره تولید مجدد',
			'partner' => 'از جیب شریک',
			'other' => 'سایر'
		];
	}
	public static function rnd_sources() {
		return [
			'business' => 'حساب جاری کسب‌وکار',
			'reserve_rnd' => 'ذخیره تحقیق و توسعه',
			'partner' => 'از جیب شریک',
			'other' => 'سایر'
		];
	}
	public static function monthly_report($jy, $jm, $refresh = false) {
		$jy = (int) $jy;
		$jm = (int) $jm;
		$key = self::CACHE_PREFIX . $jy . '_' . $jm;
		if (!$refresh) {
			$cached = get_transient($key);
			if (false !== $cached) {
				$cached['from_cache'] = true;
				return $cached;
			}
		}
		$report = self::compute($jy, $jm);
		$report['from_cache'] = false;
		set_transient($key, $report, self::CACHE_TTL);
		return $report;
	}
	private static function compute($jy, $jm) {
		$settings = Lemomiz_FD_Settings::all();
		$ms = Lemomiz_FD_Monthly_Settings::get($jy, $jm);
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$start = substr($range['start'], 0, 10);
		$end = substr($range['end'], 0, 10);
		$sales = Lemomiz_FD_WooCommerce_Reader::get_month_sales($jy, $jm);
		$revenue = (float) $sales['total_revenue'];
		$prev = self::prev_month($jy, $jm);
		$prev_sales = Lemomiz_FD_WooCommerce_Reader::get_month_sales($prev['jy'], $prev['jm']);
		$prev_rev = (float) $prev_sales['total_revenue'];
		$growth_pct = $prev_rev > 0 ? (($revenue - $prev_rev) / $prev_rev) * 100 : null;
		$calc_basis = Lemomiz_FD_Settings::get('calc_basis', 'cash');
		$cash_receipt = 0.0;
		$installment_sales = 0.0;
		$actual_received = 0.0;
		$settlement_diff = 0.0;
		$settlement_extra_fee = 0.0;
		if (class_exists('Lemomiz_FD_Gateway')) {
			$mc = Lemomiz_FD_Gateway::month_cash($jy, $jm);
			$cash_receipt = (float) $mc['cash_receipt'];
			$installment_sales = (float) $mc['installment_sales'];
			$actual_received = (float) $mc['actual_received'];
			$settlement_diff = (float) Lemomiz_FD_Gateway::settlement_difference_month($jy, $jm);
			$settlement_extra_fee = (float) Lemomiz_FD_Gateway::settlement_extra_fee_month($jy, $jm);
		} else {
			$cash_receipt = $revenue;
		}
		$income_basis = 'cash' === $calc_basis ? $cash_receipt : $revenue;
		$by_category = self::expenses_by_category($start, $end);
		$direct = 0.0;
		foreach (self::direct_category_keys() as $cat) {
			$direct += isset($by_category[$cat]) ? $by_category[$cat] : 0.0;
		}
		$expenses_all = (float) array_sum(array_map('floatval', (array) $by_category));
		$operating = $expenses_all - $direct;
		$rnd_expense = isset($by_category['rnd']) ? $by_category['rnd'] : 0.0;
		$loan_sum = self::loan_month_summary($jy, $jm);
		$loan_repay = (float) $loan_sum['due'];
		$loan_paid = (float) $loan_sum['paid'];
		$loan_unpaid = (float) $loan_sum['unpaid'];
		$personnel_salaries = class_exists('Lemomiz_FD_Personnel') ? Lemomiz_FD_Personnel::month_total($jy, $jm) : 0.0;
		$gross_profit = $income_basis - $direct;
		$operating_profit = $gross_profit - $operating - $personnel_salaries;
		$profit_after_loan = $operating_profit - $loan_repay;
		$base = max(0, $profit_after_loan);
		$created_production = $base * ((float) $ms['reserve_production_percent'] / 100);
		$created_rnd = $base * ((float) $ms['reserve_rnd_percent'] / 100);
		$created_growth = $base * ((float) $ms['reserve_growth_percent'] / 100);
		$reserves_total = $created_production + $created_rnd + $created_growth;
		$distributable = $profit_after_loan - $reserves_total;
		$spent = self::reserve_spent_in_range($start, $end);
		$debts = self::total_loan_balance();
		[$top_products, $low_products] = self::rank_products($sales['product_qty'], $sales['product_rev']);
		$thresholds = self::product_thresholds();
		$low_stock = Lemomiz_FD_WooCommerce_Reader::get_low_stock($thresholds, 5, 50);
		$expense_total = $direct + $operating + $personnel_salaries + $loan_repay;
		return [
			'jy' => $jy,
			'jm' => $jm,
			'month_label' => Lemomiz_FD_Jalali::$months[$jm] . ' ' . Lemomiz_FD_Jalali::to_persian_digits($jy),
			'revenue' => $revenue,
			'income_basis' => $income_basis,
			'calc_basis' => $calc_basis,
			'cash_receipt' => $cash_receipt,
			'actual_received' => $actual_received,
			'settlement_diff' => $settlement_diff,
			'settlement_extra_fee' => $settlement_extra_fee,
			'installment_sales' => $installment_sales,
			'future_receivables' => class_exists('Lemomiz_FD_Gateway')
				? (float) Lemomiz_FD_Gateway::future_receivables($jy, $jm)
				: 0.0,
			'order_count' => (int) $sales['order_count'],
			'shipping_income' => (float) $sales['total_shipping'],
			'discounts' => (float) $sales['total_discount'],
			'expenses_by_cat' => $by_category,
			'direct_costs' => $direct,
			'operating_costs' => $operating,
			'personnel_salaries' => $personnel_salaries,
			'loan_repay' => $loan_repay,
			'loan_paid' => $loan_paid,
			'loan_unpaid' => $loan_unpaid,
			'rnd_expense' => $rnd_expense,
			'expense_total' => $expense_total,
			'expenses_all' => $expenses_all,
			'cash_sales' => max(0.0, $revenue - $installment_sales),
			'month_profit' => $revenue - $expenses_all - $personnel_salaries - $loan_repay,
			'gross_profit' => $gross_profit,
			'operating_profit' => $operating_profit,
			'profit_after_loan' => $profit_after_loan,
			'reserve_created' => [
				'production' => $created_production,
				'rnd' => $created_rnd,
				'growth' => $created_growth
			],
			'reserve_spent' => $spent,
			'reserves_total' => $reserves_total,
			'distributable' => $distributable,
			'debts' => $debts,
			'receivables' => (float) $settings['receivables'],
			'cash_balance' => (float) $settings['cash_balance'],
			'growth_pct' => $growth_pct,
			'prev_revenue' => $prev_rev,
			'top_products' => $top_products,
			'low_products' => $low_products,
			'low_stock' => $low_stock,
			'computed_at' => current_time('mysql')
		];
	}
	public static function annual_report($jy, $refresh = false) {
		$jy = (int) $jy;
		$key = self::CACHE_PREFIX_Y . $jy;
		if (!$refresh) {
			$cached = get_transient($key);
			if (false !== $cached) {
				$cached['from_cache'] = true;
				return $cached;
			}
		}
		$months = [];
		$sum = [
			'revenue' => 0.0,
			'direct_costs' => 0.0,
			'operating_costs' => 0.0,
			'personnel_salaries' => 0.0,
			'loan_repay' => 0.0,
			'gross_profit' => 0.0,
			'operating_profit' => 0.0,
			'profit_after_loan' => 0.0,
			'reserves_total' => 0.0,
			'distributable' => 0.0,
			'expense_total' => 0.0,
			'cash_receipt' => 0.0,
			'installment_sales' => 0.0,
			'actual_received' => 0.0,
			'settlement_diff' => 0.0,
			'settlement_extra_fee' => 0.0
		];
		$created = ['production' => 0.0, 'rnd' => 0.0, 'growth' => 0.0];
		$spent = ['production' => 0.0, 'rnd' => 0.0, 'growth' => 0.0];
		$by_cat = [];
		$chart = [];
		[$cur_jy, $cur_jm] = Lemomiz_FD_Jalali::current_shamsi();
		for ($m = 1; $m <= 12; $m++) {
			if ((int) $jy === (int) $cur_jy && $m > (int) $cur_jm) {
				continue;
			}
			$r = self::monthly_report($jy, $m);
			$has_activity =
				(float) $r['revenue'] != 0.0 ||
				(float) $r['expense_total'] != 0.0 ||
				(float) $r['loan_repay'] != 0.0 ||
				(float) $r['personnel_salaries'] != 0.0 ||
				(isset($r['order_count']) && (int) $r['order_count'] > 0);
			foreach (['production', 'rnd', 'growth'] as $rk0) {
				if ((float) $r['reserve_created'][$rk0] != 0.0) {
					$has_activity = true;
				}
			}
			if (!$has_activity) {
				continue;
			}
			foreach ($sum as $k => $v) {
				$sum[$k] += (float) $r[$k];
			}
			foreach (['production', 'rnd', 'growth'] as $rk) {
				$created[$rk] += (float) $r['reserve_created'][$rk];
				$spent[$rk] += (float) (isset($r['reserve_spent'][$rk]) ? $r['reserve_spent'][$rk] : 0);
			}
			foreach ((array) $r['expenses_by_cat'] as $c => $amt) {
				$by_cat[$c] = (isset($by_cat[$c]) ? $by_cat[$c] : 0) + $amt;
			}
			$chart[] = [
				'jm' => $m,
				'label' => Lemomiz_FD_Jalali::$months[$m],
				'revenue' => (float) $r['revenue'],
				'expense' => (float) $r['expense_total'],
				'profit' => (float) $r['profit_after_loan'],
				'cash' => (float) (isset($r['cash_receipt']) ? $r['cash_receipt'] : 0),
				'future' => (float) (isset($r['future_receivables']) ? $r['future_receivables'] : 0)
			];
			$months[$m] = $r;
		}
		$settings = Lemomiz_FD_Settings::all();
		$reserve_status = self::annual_reserve_status($jy);
		$out = [
			'jy' => $jy,
			'sum' => $sum,
			'reserve_created' => $created,
			'reserve_spent' => $spent,
			'reserve_status' => $reserve_status,
			'by_category' => $by_cat,
			'chart' => $chart,
			'debts' => self::total_loan_balance(),
			'future_receivables' => class_exists('Lemomiz_FD_Gateway')
				? (float) Lemomiz_FD_Gateway::future_receivables($cur_jy, $cur_jm)
				: 0.0,
			'computed_at' => current_time('mysql'),
			'from_cache' => false
		];
		set_transient($key, $out, self::CACHE_TTL);
		return $out;
	}
	public static function earliest_jyear($fallback_jy) {
		global $wpdb;
		$dates = [];
		$pairs = [
			['expenses', 'expense_date'],
			['rnd', 'rnd_date'],
			['production', 'production_date'],
			['loans', 'loan_date']
		];
		foreach ($pairs as $p) {
			$t = Lemomiz_FD_Database::table($p[0]);
			$min = $wpdb->get_var("SELECT MIN({$p[1]}) FROM {$t}");
			if ($min) {
				$dates[] = substr($min, 0, 10);
			}
		}
		if (empty($dates)) {
			return (int) $fallback_jy;
		}
		sort($dates);
		$d = $dates[0];
		[$jy] = Lemomiz_FD_Jalali::gregorian_to_jalali(substr($d, 0, 4), substr($d, 5, 2), substr($d, 8, 2));
		return (int) $jy;
	}
	public static function year_reserve_raw($jy) {
		$created = ['production' => 0.0, 'rnd' => 0.0, 'growth' => 0.0];
		$spent = ['production' => 0.0, 'rnd' => 0.0, 'growth' => 0.0];
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		for ($m = 1; $m <= 12; $m++) {
			if ((int) $jy === (int) $cy && $m > (int) $cm) {
				continue;
			}
			$r = self::monthly_report($jy, $m);
			foreach (['production', 'rnd', 'growth'] as $k) {
				$created[$k] += (float) $r['reserve_created'][$k];
				$spent[$k] += (float) (isset($r['reserve_spent'][$k]) ? $r['reserve_spent'][$k] : 0);
			}
		}
		return ['created' => $created, 'spent' => $spent];
	}
	public static function reserve_carry_before($jy) {
		$carry = ['production' => 0.0, 'rnd' => 0.0, 'growth' => 0.0];
		$earliest = self::earliest_jyear($jy);
		for ($y = $earliest; $y < (int) $jy; $y++) {
			$raw = self::year_reserve_raw($y);
			foreach (['production', 'rnd', 'growth'] as $k) {
				$carry[$k] += $raw['created'][$k] - $raw['spent'][$k];
			}
		}
		return $carry;
	}
	public static function reserve_status($jy, $jm) {
		$carry = self::reserve_carry_before($jy);
		$created_ytd = ['production' => 0.0, 'rnd' => 0.0, 'growth' => 0.0];
		$spent_ytd = ['production' => 0.0, 'rnd' => 0.0, 'growth' => 0.0];
		$created_m = ['production' => 0.0, 'rnd' => 0.0, 'growth' => 0.0];
		$spent_m = ['production' => 0.0, 'rnd' => 0.0, 'growth' => 0.0];
		for ($m = 1; $m <= $jm; $m++) {
			$r = self::monthly_report($jy, $m);
			foreach (['production', 'rnd', 'growth'] as $k) {
				$c = (float) $r['reserve_created'][$k];
				$s = (float) (isset($r['reserve_spent'][$k]) ? $r['reserve_spent'][$k] : 0);
				$created_ytd[$k] += $c;
				$spent_ytd[$k] += $s;
				if ($m === (int) $jm) {
					$created_m[$k] = $c;
					$spent_m[$k] = $s;
				}
			}
		}
		$out = [];
		foreach (['production', 'rnd', 'growth'] as $k) {
			$balance = $carry[$k] + $created_ytd[$k] - $spent_ytd[$k];
			$opening_month = $carry[$k] + ($created_ytd[$k] - $created_m[$k]) - ($spent_ytd[$k] - $spent_m[$k]);
			$out[$k] = [
				'opening' => $opening_month,
				'created_month' => $created_m[$k],
				'spent_month' => $spent_m[$k],
				'balance' => $balance
			];
		}
		return $out;
	}
	public static function annual_reserve_status($jy) {
		$carry = self::reserve_carry_before($jy);
		$raw = self::year_reserve_raw($jy);
		$out = [];
		foreach (['production', 'rnd', 'growth'] as $k) {
			$out[$k] = [
				'opening' => $carry[$k],
				'created_year' => $raw['created'][$k],
				'spent_year' => $raw['spent'][$k],
				'balance' => $carry[$k] + $raw['created'][$k] - $raw['spent'][$k]
			];
		}
		return $out;
	}
	public static function reserve_spent_in_range($start, $end) {
		global $wpdb;
		$out = ['production' => 0.0, 'rnd' => 0.0, 'growth' => 0.0];
		$exp = Lemomiz_FD_Database::table('expenses');
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT payment_source, SUM(amount) AS total FROM {$exp}
				 WHERE expense_date BETWEEN %s AND %s AND is_realized = 1 GROUP BY payment_source",
				$start,
				$end
			),
			ARRAY_A
		);
		foreach ((array) $rows as $r) {
			if ('reserve_production' === $r['payment_source']) {
				$out['production'] += (float) $r['total'];
			}
			if ('reserve_rnd' === $r['payment_source']) {
				$out['rnd'] += (float) $r['total'];
			}
			if ('reserve_growth' === $r['payment_source']) {
				$out['growth'] += (float) $r['total'];
			}
		}
		$prod = Lemomiz_FD_Database::table('production');
		$psum = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM( IF(cost > 0, cost, material_cost + labor_cost + packaging_cost) ) FROM {$prod}
				 WHERE payment_source = 'reserve_production' AND production_date BETWEEN %s AND %s",
				$start,
				$end
			)
		);
		$out['production'] += (float) $psum;
		$rnd = Lemomiz_FD_Database::table('rnd');
		$rsum = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(amount) FROM {$rnd} WHERE payment_source = 'reserve_rnd' AND rnd_date BETWEEN %s AND %s",
				$start,
				$end
			)
		);
		$out['rnd'] += (float) $rsum;
		return $out;
	}
	public static function expenses_by_category($start, $end) {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('expenses');
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT category, SUM(amount) AS total FROM {$table}
				 WHERE expense_date BETWEEN %s AND %s AND is_realized = 1 GROUP BY category",
				$start,
				$end
			),
			ARRAY_A
		);
		$out = [];
		if ($rows) {
			foreach ($rows as $r) {
				$out[$r['category']] = (float) $r['total'];
			}
		}
		return $out;
	}
	public static function loan_payments_in_range($start, $end) {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('loan_payments');
		$sum = $wpdb->get_var(
			$wpdb->prepare("SELECT SUM(amount) FROM {$table} WHERE payment_date BETWEEN %s AND %s", $start, $end)
		);
		return (float) $sum;
	}
	public static function loan_month_summary($jy, $jm) {
		global $wpdb;
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$start = substr($range['start'], 0, 10);
		$end = substr($range['end'], 0, 10);
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$loans = Lemomiz_FD_Database::table('loans');
		$due = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(amount) FROM {$inst} WHERE loan_id IN (SELECT id FROM {$loans}) AND due_date BETWEEN %s AND %s",
				$start,
				$end
			)
		);
		$paid = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(paid_amount) FROM {$inst} WHERE loan_id IN (SELECT id FROM {$loans}) AND status = 'paid' AND paid_date BETWEEN %s AND %s",
				$start,
				$end
			)
		);
		$unpaid = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(amount) FROM {$inst} WHERE loan_id IN (SELECT id FROM {$loans}) AND status <> 'paid' AND due_date BETWEEN %s AND %s",
				$start,
				$end
			)
		);
		return ['due' => $due, 'paid' => $paid, 'unpaid' => $unpaid, 'planned' => $due];
	}
	public static function total_loan_balance() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('loans');
		$sum = $wpdb->get_var("SELECT SUM(balance) FROM {$table}");
		return (float) $sum;
	}
	public static function product_thresholds() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('product_costs');
		$rows = $wpdb->get_results(
			"SELECT woo_product_id, low_stock_threshold FROM {$table} WHERE low_stock_threshold > 0",
			ARRAY_A
		);
		$out = [];
		if ($rows) {
			foreach ($rows as $r) {
				$out[(int) $r['woo_product_id']] = (int) $r['low_stock_threshold'];
			}
		}
		return $out;
	}
	private static function rank_products($qty_map, $rev_map) {
		if (empty($qty_map)) {
			return [[], []];
		}
		arsort($qty_map);
		$names = function ($pid) {
			$p = Lemomiz_FD_WooCommerce_Reader::is_active() ? wc_get_product($pid) : null;
			return $p ? $p->get_name() : 'محصول #' . $pid;
		};
		$top = [];
		$i = 0;
		foreach ($qty_map as $pid => $qty) {
			if ($i >= 5) {
				break;
			}
			$top[] = [
				'product_id' => $pid,
				'name' => $names($pid),
				'qty' => $qty,
				'revenue' => isset($rev_map[$pid]) ? $rev_map[$pid] : 0
			];
			$i++;
		}
		$low_map = $qty_map;
		asort($low_map);
		$low = [];
		$i = 0;
		foreach ($low_map as $pid => $qty) {
			if ($i >= 5) {
				break;
			}
			$low[] = [
				'product_id' => $pid,
				'name' => $names($pid),
				'qty' => $qty,
				'revenue' => isset($rev_map[$pid]) ? $rev_map[$pid] : 0
			];
			$i++;
		}
		return [$top, $low];
	}
	public static function g_to_jy($ymd) {
		if (!$ymd) {
			return null;
		}
		[$jy] = Lemomiz_FD_Jalali::gregorian_to_jalali(substr($ymd, 0, 4), substr($ymd, 5, 2), substr($ymd, 8, 2));
		return (int) $jy;
	}
	public static function data_years() {
		global $wpdb;
		$mins = [];
		$maxs = [];
		$pairs = [
			['expenses', 'expense_date'],
			['rnd', 'rnd_date'],
			['production', 'production_date'],
			['loans', 'loan_date'],
			['loan_installments', 'due_date']
		];
		foreach ($pairs as $p) {
			$t = Lemomiz_FD_Database::table($p[0]);
			$mn = $wpdb->get_var("SELECT MIN({$p[1]}) FROM {$t}");
			$mx = $wpdb->get_var("SELECT MAX({$p[1]}) FROM {$t}");
			if ($mn) {
				$mins[] = self::g_to_jy($mn);
			}
			if ($mx) {
				$maxs[] = self::g_to_jy($mx);
			}
		}
		if (Lemomiz_FD_WooCommerce_Reader::is_active()) {
			$first = wc_get_orders([
				'type' => 'shop_order',
				'limit' => 1,
				'orderby' => 'date',
				'order' => 'ASC',
				'return' => 'objects'
			]);
			$last = wc_get_orders([
				'type' => 'shop_order',
				'limit' => 1,
				'orderby' => 'date',
				'order' => 'DESC',
				'return' => 'objects'
			]);
			if (!empty($first[0]) && is_a($first[0], 'WC_Order') && $first[0]->get_date_created()) {
				$mins[] = self::g_to_jy($first[0]->get_date_created()->date('Y-m-d'));
			}
			if (!empty($last[0]) && is_a($last[0], 'WC_Order') && $last[0]->get_date_created()) {
				$maxs[] = self::g_to_jy($last[0]->get_date_created()->date('Y-m-d'));
			}
		}
		[$cy] = Lemomiz_FD_Jalali::current_shamsi();
		$min = $mins ? min($mins) : $cy;
		$max = $maxs ? max($maxs) : $cy;
		$max = max($max, $cy);
		$years = [];
		for ($y = $max; $y >= $min; $y--) {
			$years[] = $y;
		}
		return $years ? $years : [$cy];
	}
	public static function expense_years() {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('expenses');
		$mn = $wpdb->get_var("SELECT MIN(expense_date) FROM {$t}");
		$mx = $wpdb->get_var("SELECT MAX(expense_date) FROM {$t}");
		[$cy] = Lemomiz_FD_Jalali::current_shamsi();
		if (!$mn) {
			return [$cy];
		}
		$min = self::g_to_jy($mn);
		$max = max(self::g_to_jy($mx), $cy);
		$years = [];
		for ($y = $max; $y >= $min; $y--) {
			$years[] = $y;
		}
		return $years;
	}
	private static $pay_year = [];
	public static function payments_year($jy) {
		$jy = (int) $jy;
		if (isset(self::$pay_year[$jy])) {
			return self::$pay_year[$jy];
		}
		global $wpdb;
		$yr = Lemomiz_FD_Jalali::shamsi_year_range($jy);
		$ys = substr($yr['start'], 0, 10);
		$ye = substr($yr['end'], 0, 10);
		$t_ex = Lemomiz_FD_Database::table('expenses');
		$t_pp = Lemomiz_FD_Database::table('personnel_payments');
		$t_tx = Lemomiz_FD_Database::table('fin_tx');
		$ex_rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$t_ex} WHERE expense_date BETWEEN %s AND %s ORDER BY expense_date DESC, id DESC",
				$ys,
				$ye
			),
			ARRAY_A
		);
		$pp_rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$t_pp} WHERE ( pay_date BETWEEN %s AND %s ) OR ( pay_date IS NULL AND jalali_year = %d ) ORDER BY pay_date DESC, id DESC",
				$ys,
				$ye,
				$jy
			),
			ARRAY_A
		);
		$tx_rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$t_tx} WHERE tx_type = 'transfer' AND tx_date BETWEEN %s AND %s ORDER BY tx_date DESC, id DESC",
				$ys,
				$ye
			),
			ARRAY_A
		);
		$t_in = Lemomiz_FD_Database::table('loan_installments');
		$t_ln = Lemomiz_FD_Database::table('loans');
		$in_rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT i.id, i.loan_id, i.installment_no, i.due_date, i.amount, i.status, i.paid_date, i.paid_amount, i.note, i.account_id, l.account_id AS loan_account, l.lender_name, l.loan_type, l.icon, l.repayment_months FROM {$t_in} i INNER JOIN {$t_ln} l ON l.id = i.loan_id WHERE i.due_date BETWEEN %s AND %s ORDER BY i.due_date DESC, i.id DESC",
				$ys,
				$ye
			),
			ARRAY_A
		);
		$month_of = function ($gdate) {
			$g = explode('-', substr((string) $gdate, 0, 10));
			$j = Lemomiz_FD_Jalali::gregorian_to_jalali((int) $g[0], (int) ($g[1] ?? 1), (int) ($g[2] ?? 1));
			return max(1, min(12, (int) $j[1]));
		};
		$zero = array_fill(1, 12, 0.0);
		$out = [
			'items' => array_fill(1, 12, []),
			'm_exp' => $zero,
			'm_pend' => $zero,
			'm_sal' => $zero,
			'm_tx' => $zero,
			'm_inst' => $zero,
			'm_inst_paid' => $zero,
			'm_cat' => array_fill(1, 12, []),
			'm_cnt' => array_fill(1, 12, 0)
		];
		foreach ($ex_rows as $e) {
			$mn = $month_of($e['expense_date']);
			$amt = (float) $e['amount'];
			$ok = !isset($e['is_realized']) || (int) $e['is_realized'];
			if ($ok) {
				$out['m_exp'][$mn] += $amt;
				$ck = (string) $e['category'];
				$out['m_cat'][$mn][$ck] = ($out['m_cat'][$mn][$ck] ?? 0) + $amt;
			} else {
				$out['m_pend'][$mn] += $amt;
			}
			$out['m_cnt'][$mn]++;
			$out['items'][$mn][] = ['kind' => 'expense', 'date' => $e['expense_date'], 'row' => $e, 'ok' => $ok];
		}
		foreach ($pp_rows as $p) {
			$mn = $p['pay_date'] ? $month_of($p['pay_date']) : max(1, min(12, (int) $p['jalali_month']));
			$out['m_sal'][$mn] += (float) $p['amount'];
			$out['m_cnt'][$mn]++;
			$out['items'][$mn][] = [
				'kind' => 'salary',
				'date' => $p['pay_date'] ? $p['pay_date'] : $ys,
				'row' => $p,
				'ok' => true
			];
		}
		foreach ($tx_rows as $t) {
			$mn = $month_of($t['tx_date']);
			$out['m_tx'][$mn] += (float) $t['amount'];
			$out['m_cnt'][$mn]++;
			$out['items'][$mn][] = ['kind' => 'transfer', 'date' => $t['tx_date'], 'row' => $t, 'ok' => true];
		}
		$today = current_time('Y-m-d');
		foreach ($in_rows as $r) {
			$mn = $month_of($r['due_date']);
			$paid = 'paid' === $r['status'];
			$amt = $paid && (float) $r['paid_amount'] > 0 ? (float) $r['paid_amount'] : (float) $r['amount'];
			$out['m_inst'][$mn] += $amt;
			if ($paid) {
				$out['m_inst_paid'][$mn] += $amt;
			}
			$r['overdue'] = !$paid && (string) $r['due_date'] < $today;
			$out['m_cnt'][$mn]++;
			$out['items'][$mn][] = [
				'kind' => 'installment',
				'date' => $paid && $r['paid_date'] ? $r['paid_date'] : $r['due_date'],
				'row' => $r,
				'ok' => $paid
			];
		}
		for ($m = 1; $m <= 12; $m++) {
			usort($out['items'][$m], function ($a, $b) {
				return strcmp((string) $b['date'], (string) $a['date']);
			});
			arsort($out['m_cat'][$m]);
		}
		self::$pay_year[$jy] = $out;
		return $out;
	}
	public static function expenses_monthly($jy) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('expenses');
		$out = [];
		for ($m = 1; $m <= 12; $m++) {
			$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $m);
			$start = substr($range['start'], 0, 10);
			$end = substr($range['end'], 0, 10);
			$sum = (float) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT SUM(amount) FROM {$t} WHERE expense_date BETWEEN %s AND %s AND is_realized = 1",
					$start,
					$end
				)
			);
			$out[] = ['jm' => $m, 'label' => Lemomiz_FD_Jalali::$months[$m], 'total' => $sum];
		}
		return $out;
	}
	public static function loan_installments_due_month($jy, $jm, $only_unpaid = true) {
		global $wpdb;
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$start = substr($range['start'], 0, 10);
		$end = substr($range['end'], 0, 10);
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$loans = Lemomiz_FD_Database::table('loans');
		$cond = $only_unpaid ? " AND i.status <> 'paid'" : '';
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT i.id, i.loan_id, i.installment_no, i.due_date, i.amount, i.status,
				        l.lender_name, l.lender_type, l.lender_partner_key
				 FROM {$inst} i LEFT JOIN {$loans} l ON l.id = i.loan_id
				 WHERE l.id IS NOT NULL AND i.due_date BETWEEN %s AND %s{$cond}
				 ORDER BY i.due_date ASC",
				$start,
				$end
			),
			ARRAY_A
		);
		return (array) $rows;
	}
	public static function product_stats($refresh = false) {
		if (!Lemomiz_FD_WooCommerce_Reader::is_active()) {
			return ['total_products' => 0, 'inventory_value' => 0.0, 'sold_year' => 0];
		}
		$key = 'lemomiz_fd_product_stats2';
		if (!$refresh) {
			$cached = get_transient($key);
			if (false !== $cached) {
				return $cached;
			}
		}
		global $wpdb;
		$pc_table = Lemomiz_FD_Database::table('product_costs');
		$pc_rows = (array) $wpdb->get_results(
			"SELECT woo_product_id, material_cost, production_cost, packaging_cost, shipping_cost FROM {$pc_table}",
			ARRAY_A
		);
		$costs_map = [];
		foreach ($pc_rows as $pc) {
			$costs_map[(int) $pc['woo_product_id']] =
				(float) $pc['material_cost'] +
				(float) $pc['production_cost'] +
				(float) $pc['packaging_cost'] +
				(float) $pc['shipping_cost'];
		}
		$total = 0;
		$value = 0.0;
		$prod_value = 0.0;
		$sold = 0;
		$page = 1;
		do {
			$data = Lemomiz_FD_WooCommerce_Reader::get_product_rows($page, 100, '');
			foreach ($data['items'] as $p) {
				$total++;
				$pid = (int) $p['product_id'];
				if (!empty($p['variations'])) {
					foreach ($p['variations'] as $v) {
						$stk = null === $v['stock'] ? 0.0 : max(0.0, (float) $v['stock']);
						$value += (float) $v['price'] * $stk;
						$unit = isset($costs_map[(int) $v['id']])
							? $costs_map[(int) $v['id']]
							: (isset($costs_map[$pid])
								? $costs_map[$pid]
								: 0.0);
						$prod_value += $unit * $stk;
					}
				} else {
					$stk = null === $p['stock'] ? 0.0 : max(0.0, (float) $p['stock']);
					$value += (float) $p['price'] * $stk;
					$prod_value += (isset($costs_map[$pid]) ? $costs_map[$pid] : 0.0) * $stk;
				}
			}
			$page++;
		} while ($page <= $data['pages'] && $page <= 60);
		$out = [
			'total_products' => $total,
			'inventory_value' => $value,
			'production_value' => $prod_value,
			'sold_year' => $sold
		];
		set_transient($key, $out, HOUR_IN_SECONDS);
		return $out;
	}
	public static function prev_month($jy, $jm) {
		$jm--;
		if ($jm < 1) {
			$jm = 12;
			$jy--;
		}
		return ['jy' => $jy, 'jm' => $jm];
	}
	public static function flush_cache($jy, $jm) {
		delete_transient(self::CACHE_PREFIX . (int) $jy . '_' . (int) $jm);
		delete_transient(self::CACHE_PREFIX_Y . (int) $jy);
	}
	public static function flush_all_cache() {
		global $wpdb;
		self::$pay_year = [];
		if (class_exists('Lemomiz_FD_Notifications')) {
			Lemomiz_FD_Notifications::flush();
		}
		$wpdb->query(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_" .
				self::CACHE_PREFIX .
				"%' OR option_name LIKE '_transient_timeout_" .
				self::CACHE_PREFIX .
				"%' OR option_name LIKE '_transient_" .
				self::CACHE_PREFIX_Y .
				"%' OR option_name LIKE '_transient_timeout_" .
				self::CACHE_PREFIX_Y .
				"%'"
		);
	}
}
