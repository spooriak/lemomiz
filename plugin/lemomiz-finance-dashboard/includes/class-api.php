<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Api {
	const NS = 'lemomiz-fd/v1';
	const API_VERSION = 1;
	const OPT_ENABLED = 'lemomiz_fd_api_enabled';
	const OPT_KEY = 'lemomiz_fd_api_key_id';
	const OPT_SECRET = 'lemomiz_fd_api_secret';
	const OPT_IPS = 'lemomiz_fd_api_allowed_ips';
	const OPT_LOG = 'lemomiz_fd_api_log';
	const MAX_SKEW = 300;
	const NONCE_TTL = 600;
	const RATE_LIMIT = 300;
	const RATE_WINDOW = 600;
	const LOG_SIZE = 50;
	const MAX_RANGE = 400;
	const MAX_PER_PAGE = 500;
	const MAX_LOOKUP = 200;
	const MAX_MONTHS = 12;
	private static $auth_code = '';
	public static function init() {
		add_action('rest_api_init', [__CLASS__, 'register_routes']);
		add_filter('rest_request_after_callbacks', [__CLASS__, 'after_callbacks'], 99, 3);
	}
	public static function enabled() {
		return '1' === (string) get_option(self::OPT_ENABLED, '0');
	}
	public static function key_id() {
		return (string) get_option(self::OPT_KEY, '');
	}
	private static function secret() {
		return (string) get_option(self::OPT_SECRET, '');
	}
	public static function secret_hint() {
		$s = self::secret();
		return '' === $s ? '' : substr($s, -4);
	}
	public static function allowed_ips() {
		$raw = (string) get_option(self::OPT_IPS, '');
		$out = [];
		foreach (preg_split('/[\r\n]+/', $raw) as $line) {
			$line = trim($line);
			if ('' !== $line && false !== filter_var($line, FILTER_VALIDATE_IP)) {
				$out[] = $line;
			}
		}
		return array_values(array_unique($out));
	}
	public static function log_rows() {
		$log = get_option(self::OPT_LOG, []);
		return is_array($log) ? array_reverse($log) : [];
	}
	private static function put($name, $value) {
		if (false === get_option($name, false)) {
			add_option($name, $value, '', 'no');
		} else {
			update_option($name, $value, false);
		}
	}
	public static function save_settings($enabled, $ips) {
		self::put(self::OPT_ENABLED, $enabled ? '1' : '0');
		self::put(self::OPT_IPS, implode("\n", $ips));
	}
	public static function rotate_key() {
		$key = 'lfd_' . bin2hex(random_bytes(6));
		$secret = bin2hex(random_bytes(32));
		self::put(self::OPT_KEY, $key);
		self::put(self::OPT_SECRET, $secret);
		return ['key_id' => $key, 'secret' => $secret];
	}
	public static function base_url() {
		return rest_url(self::NS . '/');
	}
	public static function register_routes() {
		$routes = [
			'/meta' => 'r_meta',
			'/spaces' => 'r_spaces',
			'/accounts' => 'r_accounts',
			'/people' => 'r_people',
			'/categories' => 'r_categories',
			'/settings' => 'r_settings',
			'/loans' => 'r_loans',
			'/events' => 'r_events',
			'/events/lookup' => 'r_lookup',
			'/reports/monthly' => 'r_reports_monthly'
		];
		foreach ($routes as $path => $cb) {
			register_rest_route(self::NS, $path, [
				'methods' => WP_REST_Server::READABLE,
				'callback' => [__CLASS__, $cb],
				'permission_callback' => [__CLASS__, 'authenticate']
			]);
		}
	}
	private static function err($code, $message, $status) {
		self::$auth_code = $code;
		return new WP_Error($code, $message, ['status' => $status]);
	}
	private static function client_ip() {
		$ip = isset($_SERVER['REMOTE_ADDR']) ? trim((string) wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
		return false !== filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
	}
	public static function canonical_query(WP_REST_Request $request) {
		$q = (array) $request->get_query_params();
		unset($q['rest_route']);
		ksort($q, SORT_STRING);
		$pairs = [];
		foreach ($q as $k => $v) {
			if (is_array($v) || is_object($v)) {
				return new WP_Error('lfd_bad_request', 'پارامتر آرایه‌ای پشتیبانی نمی‌شود.', ['status' => 400]);
			}
			$pairs[] = rawurlencode((string) $k) . '=' . rawurlencode((string) $v);
		}
		return implode('&', $pairs);
	}
	public static function authenticate(WP_REST_Request $request) {
		self::$auth_code = '';
		if (!self::enabled() || !Lemomiz_FD_License::is_valid()) {
			return self::err('lfd_disabled', 'API غیرفعال است.', 403);
		}
		if (!is_ssl()) {
			return self::err('lfd_https_required', 'فقط درخواست HTTPS پذیرفته می‌شود.', 403);
		}
		$allowed = self::allowed_ips();
		if (!empty($allowed) && !in_array(self::client_ip(), $allowed, true)) {
			return self::err('lfd_ip_denied', 'این IP اجازه‌ی دسترسی ندارد.', 403);
		}
		$key = (string) $request->get_header('x_lfd_key');
		$ts = (string) $request->get_header('x_lfd_timestamp');
		$nonce = (string) $request->get_header('x_lfd_nonce');
		$sig = (string) $request->get_header('x_lfd_signature');
		if (
			'' === $key ||
			'' === $ts ||
			'' === $nonce ||
			'' === $sig ||
			!preg_match('/^\d{1,12}$/', $ts) ||
			!preg_match('/^[A-Za-z0-9]{16,64}$/', $nonce)
		) {
			return self::err('lfd_auth_missing', 'هدرهای احراز هویت ناقص یا نامعتبر است.', 401);
		}
		$stored_key = self::key_id();
		$secret = self::secret();
		$invalid = 'کلید یا امضا نامعتبر است.';
		if ('' === $stored_key || '' === $secret || !hash_equals($stored_key, $key)) {
			return self::err('lfd_auth_invalid', $invalid, 401);
		}
		if (abs(time() - (int) $ts) > self::MAX_SKEW) {
			return self::err('lfd_auth_expired', 'زمان درخواست منقضی شده است.', 401);
		}
		$query = self::canonical_query($request);
		if (is_wp_error($query)) {
			self::$auth_code = 'lfd_bad_request';
			return $query;
		}
		$sts = implode("\n", [
			strtoupper($request->get_method()),
			$request->get_route(),
			$query,
			$ts,
			$nonce,
			hash('sha256', (string) $request->get_body())
		]);
		$expected = hash_hmac('sha256', $sts, $secret);
		if (!preg_match('/^[0-9a-f]{64}$/', $sig) || !hash_equals($expected, $sig)) {
			return self::err('lfd_auth_invalid', $invalid, 401);
		}
		$nk = 'lfd_n_' . md5($key . $nonce);
		if (false !== get_transient($nk)) {
			return self::err('lfd_replay', 'این nonce قبلاً استفاده شده است.', 401);
		}
		set_transient($nk, 1, self::NONCE_TTL);
		$rk = 'lfd_rl_' . md5($key);
		$win = get_transient($rk);
		$now = time();
		if (!is_array($win) || $now - (int) $win['t'] >= self::RATE_WINDOW) {
			$win = ['t' => $now, 'n' => 0];
		}
		$win['n'] = (int) $win['n'] + 1;
		set_transient($rk, $win, max(1, self::RATE_WINDOW - ($now - (int) $win['t'])));
		if ($win['n'] > self::RATE_LIMIT) {
			return self::err('lfd_rate_limited', 'تعداد درخواست‌ها از حد مجاز گذشته است.', 429);
		}
		return true;
	}
	public static function after_callbacks($response, $handler, $request) {
		if (
			!($request instanceof WP_REST_Request) ||
			0 !== strpos((string) $request->get_route(), '/' . self::NS . '/')
		) {
			return $response;
		}
		$code = '';
		if (is_wp_error($response)) {
			$code = $response->get_error_code();
			$response = function_exists('rest_convert_error_to_response')
				? rest_convert_error_to_response($response)
				: self::error_response($response);
		} else {
			$response = rest_ensure_response($response);
		}
		$response->header('Cache-Control', 'no-store');
		self::log($request->get_route(), $response->get_status(), $code);
		return $response;
	}
	private static function error_response(WP_Error $e) {
		$data = $e->get_error_data();
		$status = is_array($data) && isset($data['status']) ? (int) $data['status'] : 500;
		return new WP_REST_Response(
			['code' => $e->get_error_code(), 'message' => $e->get_error_message(), 'data' => ['status' => $status]],
			$status
		);
	}
	private static function log($route, $status, $code) {
		$log = get_option(self::OPT_LOG, []);
		if (!is_array($log)) {
			$log = [];
		}
		$log[] = [
			'time' => gmdate('Y-m-d\TH:i:s\Z'),
			'route' => substr((string) $route, 0, 120),
			'ip' => self::client_ip(),
			'status' => (int) $status,
			'code' => (string) $code
		];
		if (count($log) > self::LOG_SIZE) {
			$log = array_slice($log, -self::LOG_SIZE);
		}
		self::put(self::OPT_LOG, $log);
	}
	public static function money($v) {
		if (null === $v || '' === $v) {
			return null;
		}
		return self::cents_to_str(self::to_cents($v));
	}
	public static function to_cents($v) {
		if (is_int($v)) {
			return $v * 100;
		}
		$s = trim((string) $v);
		if (preg_match('/^(-?)(\d*)(?:\.(\d*))?$/', $s, $m) && ('' !== $m[2] || (isset($m[3]) && '' !== $m[3]))) {
			$frac = isset($m[3]) ? $m[3] : '';
			$cents = (int) ('' === $m[2] ? '0' : $m[2]) * 100 + (int) str_pad(substr($frac, 0, 2), 2, '0');
			if (strlen($frac) > 2 && (int) $frac[2] >= 5) {
				$cents++;
			}
			return '-' === $m[1] ? -$cents : $cents;
		}
		return (int) round((float) $v * 100);
	}
	public static function cents_to_str($c) {
		$c = (int) $c;
		$neg = $c < 0;
		$c = abs($c);
		return ($neg ? '-' : '') . intdiv($c, 100) . '.' . str_pad((string) ($c % 100), 2, '0', STR_PAD_LEFT);
	}
	public static function iso($local) {
		$local = (string) $local;
		if ('' === $local || 0 === strpos($local, '0000-00-00')) {
			return null;
		}
		return get_gmt_from_date($local, 'Y-m-d\TH:i:s\Z');
	}
	public static function date_or_null($d) {
		$d = substr((string) $d, 0, 10);
		return '' === $d || '0000-00-00' === $d ? null : $d;
	}
	public static function int_or_null($v) {
		return null === $v || '' === $v || (int) $v <= 0 ? null : (int) $v;
	}
	public static function now_iso() {
		return gmdate('Y-m-d\TH:i:s\Z');
	}
	private static function envelope($data, $pagination = null) {
		$out = ['ok' => true, 'api_version' => self::API_VERSION, 'generated_at' => self::now_iso(), 'data' => $data];
		if (null !== $pagination) {
			$out['pagination'] = $pagination;
		}
		return new WP_REST_Response($out, 200);
	}
	private static function bad($code, $message) {
		return new WP_Error($code, $message, ['status' => 400]);
	}
	private static function valid_date($d) {
		if (!is_string($d) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) {
			return false;
		}
		return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
	}
	private static function table($k) {
		return Lemomiz_FD_Database::table($k);
	}
	public static function r_meta(WP_REST_Request $request) {
		global $wpdb;
		$parts = [
			'SELECT MIN(expense_date) FROM ' . self::table('expenses'),
			'SELECT MIN(tx_date) FROM ' . self::table('fin_tx'),
			'SELECT MIN(pay_date) FROM ' . self::table('personnel_payments'),
			'SELECT MIN(loan_date) FROM ' . self::table('loans'),
			'SELECT MIN(actual_received_date) FROM ' . self::table('gateway_monthly_settlements')
		];
		$min = null;
		foreach ($parts as $sql) {
			$d = self::date_or_null($wpdb->get_var($sql));
			if (null !== $d && (null === $min || $d < $min)) {
				$min = $d;
			}
		}
		$woo = Lemomiz_FD_Security::is_woocommerce_active();
		return self::envelope([
			'plugin_version' => LEMOMIZ_FD_VERSION,
			'api_version' => self::API_VERSION,
			'site_url' => home_url('/'),
			'site_name' => wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES),
			'currency_code' =>
				$woo && function_exists('get_woocommerce_currency') ? (string) get_woocommerce_currency() : null,
			'amount_unit' => 'toman',
			'timezone' => wp_timezone_string(),
			'server_time' => self::now_iso(),
			'woocommerce_active' => (bool) $woo,
			'earliest_date' => $min,
			'calc_basis' => (string) Lemomiz_FD_Settings::get('calc_basis', 'cash')
		]);
	}
	public static function r_spaces(WP_REST_Request $request) {
		$bid = Lemomiz_FD_Finspace::business_space_id();
		$out = [];
		foreach (Lemomiz_FD_Finspace::spaces() as $s) {
			$out[] = [
				'id' => (int) $s['id'],
				'name' => (string) $s['name'],
				'space_type' => (string) $s['space_type'],
				'is_active' => (bool) (int) $s['is_active'],
				'sort_order' => (int) $s['sort_order'],
				'is_business_main' => (int) $s['id'] === (int) $bid,
				'created_at' => self::iso($s['created_at']),
				'updated_at' => self::iso($s['updated_at'])
			];
		}
		return self::envelope($out);
	}
	public static function r_accounts(WP_REST_Request $request) {
		$bal = Lemomiz_FD_Finspace::balances();
		$asof = self::now_iso();
		$out = [];
		foreach (Lemomiz_FD_Finspace::accounts() as $a) {
			$id = (int) $a['id'];
			$b = isset($bal[$id])
				? $bal[$id]
				: [
					'opening' => (float) $a['opening_balance'],
					'in' => 0,
					'out' => 0,
					'balance' => (float) $a['opening_balance']
				];
			$out[] = [
				'id' => $id,
				'space_id' => self::int_or_null($a['space_id']),
				'name' => (string) $a['name'],
				'account_type' => (string) $a['account_type'],
				'bank_name' => '' !== (string) $a['bank_name'] ? (string) $a['bank_name'] : null,
				'opening_balance' => self::money($a['opening_balance']),
				'opening_date' => self::date_or_null($a['opening_date']),
				'is_active' => (bool) (int) $a['is_active'],
				'created_at' => self::iso($a['created_at']),
				'updated_at' => self::iso($a['updated_at']),
				'balance' => [
					'opening' => self::cents_to_str((int) round((float) $b['opening'] * 100)),
					'in' => self::cents_to_str((int) round((float) $b['in'] * 100)),
					'out' => self::cents_to_str((int) round((float) $b['out'] * 100)),
					'balance' => self::cents_to_str((int) round((float) $b['balance'] * 100))
				],
				'balance_as_of' => $asof
			];
		}
		return self::envelope($out);
	}
	public static function r_people(WP_REST_Request $request) {
		$out = [];
		foreach (Lemomiz_FD_Personnel::all() as $p) {
			$out[] = [
				'id' => (int) $p['id'],
				'full_name' => (string) $p['full_name'],
				'role' => '' !== (string) $p['role'] ? (string) $p['role'] : null,
				'monthly_salary' => self::money($p['monthly_salary']),
				'start_date' => self::date_or_null($p['start_date']),
				'end_date' => self::date_or_null($p['end_date']),
				'account_id' => self::int_or_null($p['account_id']),
				'space_id' => self::int_or_null($p['space_id']),
				'is_active' => (bool) (int) $p['is_active'],
				'created_at' => self::iso($p['created_at']),
				'updated_at' => self::iso($p['updated_at'])
			];
		}
		usort($out, function ($a, $b) {
			return $a['id'] - $b['id'];
		});
		return self::envelope($out);
	}
	public static function r_categories(WP_REST_Request $request) {
		$locked = Lemomiz_FD_Calculator::locked_categories();
		$out = [];
		foreach (Lemomiz_FD_Calculator::category_rows() as $k => $r) {
			$key = isset($r['key']) ? (string) $r['key'] : (string) $k;
			$out[] = [
				'key' => $key,
				'label' => (string) ($r['label'] ?? $key),
				'type' => 'direct' === ($r['type'] ?? '') ? 'direct' : 'operating',
				'locked' => in_array($key, $locked, true)
			];
		}
		return self::envelope($out);
	}
	public static function r_settings(WP_REST_Request $request) {
		global $wpdb;
		$ex = self::table('expenses');
		$lo = self::table('loans');
		$keys = (array) $wpdb->get_col(
			"SELECT DISTINCT payer FROM {$ex} WHERE payer IS NOT NULL AND payer <> '' AND payer <> 'business'"
		);
		$keys = array_merge(
			$keys,
			(array) $wpdb->get_col(
				"SELECT DISTINCT lender_partner_key FROM {$lo} WHERE lender_partner_key IS NOT NULL AND lender_partner_key <> ''"
			)
		);
		$keys = array_values(array_unique(array_map('strval', $keys)));
		sort($keys, SORT_STRING);
		$monthly = [];
		$rows = (array) Lemomiz_FD_Monthly_Settings::all_rows();
		usort($rows, function ($a, $b) {
			return (int) $a['jalali_year'] * 12 +
				(int) $a['jalali_month'] -
				((int) $b['jalali_year'] * 12 + (int) $b['jalali_month']);
		});
		foreach ($rows as $r) {
			$jy = (int) $r['jalali_year'];
			$jm = (int) $r['jalali_month'];
			$rg = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
			$sal = json_decode((string) $r['salaries_json'], true);
			$sm = [];
			if (is_array($sal)) {
				ksort($sal);
				foreach ($sal as $pid => $amt) {
					if (is_scalar($amt)) {
						$sm[(string) (int) $pid] = self::money($amt);
					}
				}
			}
			$monthly[] = [
				'jalali_year' => $jy,
				'jalali_month' => $jm,
				'effective_from' => substr($rg['start'], 0, 10),
				'share_pouria' => self::money($r['share_pouria']),
				'share_pedram' => self::money($r['share_pedram']),
				'reserve_production_percent' => self::money($r['reserve_production_percent']),
				'reserve_rnd_percent' => self::money($r['reserve_rnd_percent']),
				'reserve_growth_percent' => self::money($r['reserve_growth_percent']),
				'salaries' => empty($sm) ? new stdClass() : $sm
			];
		}
		return self::envelope([
			'ownership' => [
				'pouria' => self::money(Lemomiz_FD_Settings::get('ownership_pouria', 50)),
				'pedram' => self::money(Lemomiz_FD_Settings::get('ownership_pedram', 50))
			],
			'partner_keys' => $keys,
			'reserves_default' => [
				'production' => self::money(Lemomiz_FD_Settings::get('reserve_production_pct', 25)),
				'rnd' => self::money(Lemomiz_FD_Settings::get('reserve_rnd_pct', 5)),
				'growth' => self::money(Lemomiz_FD_Settings::get('reserve_growth_pct', 10))
			],
			'monthly' => $monthly
		]);
	}
	public static function r_loans(WP_REST_Request $request) {
		global $wpdb;
		$lo = self::table('loans');
		$li = self::table('loan_installments');
		$loans = (array) $wpdb->get_results(
			"SELECT id, loan_date, lender_type, lender_partner_key, lender_name, loan_type, amount, rate, total_repayment, repayment_months, monthly_installment, repayment_start, repayment_end, repayment_status, repaid_amount, balance, account_id, created_at, updated_at FROM {$lo} ORDER BY id ASC",
			ARRAY_A
		);
		$inst = (array) $wpdb->get_results(
			"SELECT id, loan_id, installment_no, due_date, amount, status, paid_date, paid_amount, account_id, created_at, updated_at FROM {$li} ORDER BY loan_id ASC, installment_no ASC, id ASC",
			ARRAY_A
		);
		$by = [];
		foreach ($inst as $i) {
			$by[(int) $i['loan_id']][] = [
				'id' => (int) $i['id'],
				'installment_no' => (int) $i['installment_no'],
				'due_date' => self::date_or_null($i['due_date']),
				'amount' => self::money($i['amount']),
				'status' => (string) $i['status'],
				'paid_date' => self::date_or_null($i['paid_date']),
				'paid_amount' => 'paid' === $i['status'] ? self::money($i['paid_amount']) : null,
				'account_id' => self::int_or_null($i['account_id']),
				'updated_at' => self::iso($i['updated_at'] ? $i['updated_at'] : $i['created_at'])
			];
		}
		$out = [];
		foreach ($loans as $l) {
			$id = (int) $l['id'];
			$out[] = [
				'id' => $id,
				'loan_date' => self::date_or_null($l['loan_date']),
				'lender_type' => (string) $l['lender_type'],
				'lender_partner_key' =>
					'' !== (string) $l['lender_partner_key'] ? (string) $l['lender_partner_key'] : null,
				'lender_name' => '' !== (string) $l['lender_name'] ? (string) $l['lender_name'] : null,
				'loan_type' => '' !== (string) $l['loan_type'] ? (string) $l['loan_type'] : null,
				'amount' => self::money($l['amount']),
				'rate' => self::money($l['rate']),
				'total_repayment' => self::money($l['total_repayment']),
				'repayment_months' => (int) $l['repayment_months'],
				'monthly_installment' => self::money($l['monthly_installment']),
				'repayment_start' => self::date_or_null($l['repayment_start']),
				'repayment_end' => self::date_or_null($l['repayment_end']),
				'repayment_status' => '' !== (string) $l['repayment_status'] ? (string) $l['repayment_status'] : null,
				'repaid_amount' => self::money($l['repaid_amount']),
				'balance' => self::money($l['balance']),
				'account_id' => self::int_or_null($l['account_id']),
				'created_at' => self::iso($l['created_at']),
				'updated_at' => self::iso($l['updated_at']),
				'installments' => $by[$id] ?? []
			];
		}
		return self::envelope($out);
	}
	public static function r_events(WP_REST_Request $request) {
		$from = (string) $request->get_param('from');
		$to = (string) $request->get_param('to');
		if (!self::valid_date($from) || !self::valid_date($to)) {
			return self::bad('lfd_bad_request', 'پارامترهای from و to الزامی و به شکل Y-m-d هستند.');
		}
		if ($from > $to) {
			return self::bad('lfd_bad_request', 'from نباید بعد از to باشد.');
		}
		$days =
			(int) round((strtotime($to . ' 00:00:00 UTC') - strtotime($from . ' 00:00:00 UTC')) / DAY_IN_SECONDS) + 1;
		if ($days > self::MAX_RANGE) {
			return self::bad('lfd_range_too_large', 'بازه‌ی تاریخ حداکثر ۴۰۰ روز است.');
		}
		$kinds = null;
		$kraw = (string) $request->get_param('kinds');
		if ('' !== trim($kraw)) {
			$kinds = [];
			foreach (explode(',', $kraw) as $k) {
				$k = trim($k);
				if ('' === $k) {
					continue;
				}
				if (!in_array($k, Lemomiz_FD_Api_Events::kinds(), true)) {
					return self::bad('lfd_bad_request', 'نوع رویداد نامعتبر: ' . sanitize_key($k));
				}
				$kinds[] = $k;
			}
		}
		$page = null !== $request->get_param('page') ? (int) $request->get_param('page') : 1;
		$pp = null !== $request->get_param('per_page') ? (int) $request->get_param('per_page') : 200;
		if ($page < 1 || $pp < 1 || $pp > self::MAX_PER_PAGE) {
			return self::bad('lfd_bad_request', 'page باید ۱ یا بیشتر و per_page بین ۱ تا ۵۰۰ باشد.');
		}
		$all = Lemomiz_FD_Api_Events::range($from, $to, $kinds);
		$total = count($all);
		return self::envelope(array_slice($all, ($page - 1) * $pp, $pp), [
			'page' => $page,
			'per_page' => $pp,
			'total' => $total,
			'total_pages' => (int) ceil($total / $pp)
		]);
	}
	public static function r_lookup(WP_REST_Request $request) {
		$raw = (string) $request->get_param('uids');
		$uids = array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)), 'strlen')));
		if (empty($uids)) {
			return self::bad('lfd_bad_request', 'پارامتر uids الزامی است.');
		}
		if (count($uids) > self::MAX_LOOKUP) {
			return self::bad('lfd_bad_request', 'حداکثر ۲۰۰ uid در هر درخواست.');
		}
		return self::envelope(Lemomiz_FD_Api_Events::lookup($uids));
	}
	public static function r_reports_monthly(WP_REST_Request $request) {
		$from = (string) $request->get_param('from');
		$to = (string) $request->get_param('to');
		if (!preg_match('/^(\d{4})-(\d{2})$/', $from, $a) || !preg_match('/^(\d{4})-(\d{2})$/', $to, $b)) {
			return self::bad('lfd_bad_request', 'from و to به شکل ماه جلالی YYYY-MM هستند.');
		}
		$fa = (int) $a[1] * 12 + (int) $a[2] - 1;
		$ta = (int) $b[1] * 12 + (int) $b[2] - 1;
		if ((int) $a[2] < 1 || (int) $a[2] > 12 || (int) $b[2] < 1 || (int) $b[2] > 12 || $fa > $ta) {
			return self::bad('lfd_bad_request', 'بازه‌ی ماه نامعتبر است.');
		}
		if ($ta - $fa + 1 > self::MAX_MONTHS) {
			return self::bad('lfd_range_too_large', 'حداکثر ۱۲ ماه در هر درخواست.');
		}
		$out = [];
		for ($o = $fa; $o <= $ta; $o++) {
			$jy = intdiv($o, 12);
			$jm = ($o % 12) + 1;
			$r = Lemomiz_FD_Calculator::monthly_report($jy, $jm);
			$rg = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
			$by = [];
			foreach ((array) ($r['expenses_by_cat'] ?? []) as $ck => $cv) {
				$by[(string) $ck] = self::money(is_array($cv) ? $cv['amount'] ?? 0 : $cv);
			}
			$top = [];
			foreach (array_slice((array) ($r['top_products'] ?? []), 0, 5) as $tp) {
				$top[] = [
					'product_id' => (int) $tp['product_id'],
					'name' => (string) $tp['name'],
					'qty' => (int) $tp['qty'],
					'revenue' => self::money($tp['revenue'])
				];
			}
			$rc = (array) ($r['reserve_created'] ?? []);
			$m = function ($k) use ($r) {
				return self::money(isset($r[$k]) ? $r[$k] : 0);
			};
			$out[] = [
				'jalali_year' => $jy,
				'jalali_month' => $jm,
				'period_start' => substr($rg['start'], 0, 10),
				'period_end' => substr($rg['end'], 0, 10),
				'revenue' => $m('revenue'),
				'order_count' => (int) ($r['order_count'] ?? 0),
				'shipping_income' => $m('shipping_income'),
				'discounts' => $m('discounts'),
				'cash_receipt' => $m('cash_receipt'),
				'installment_sales' => $m('installment_sales'),
				'actual_received' => $m('actual_received'),
				'future_receivables' => $m('future_receivables'),
				'expenses_by_category' => empty($by) ? new stdClass() : $by,
				'direct_costs' => $m('direct_costs'),
				'operating_costs' => $m('operating_costs'),
				'personnel_salaries' => $m('personnel_salaries'),
				'loan_repay' => $m('loan_repay'),
				'gross_profit' => $m('gross_profit'),
				'operating_profit' => $m('operating_profit'),
				'profit_after_loan' => $m('profit_after_loan'),
				'reserve_created' => [
					'production' => self::money($rc['production'] ?? 0),
					'rnd' => self::money($rc['rnd'] ?? 0),
					'growth' => self::money($rc['growth'] ?? 0)
				],
				'reserves_total' => $m('reserves_total'),
				'distributable' => $m('distributable'),
				'top_products' => $top,
				'computed_at' => self::iso($r['computed_at'] ?? '')
			];
		}
		return self::envelope($out);
	}
}
