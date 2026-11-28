<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Notifications {
	const LOG_OPTION = 'lemomiz_fd_notif_log';
	const READ_META = 'lemomiz_fd_notif_read';
	const CACHE_KEY = 'lemomiz_fd_notif_v1';
	const LOG_MAX = 150;
	private static $list = null;
	public static function flush() {
		self::$list = null;
		delete_transient(self::CACHE_KEY);
	}
	public static function active($force = false) {
		if (null !== self::$list && !$force) {
			return self::$list;
		}
		$cached = $force ? false : get_transient(self::CACHE_KEY);
		if (is_array($cached)) {
			self::$list = $cached;
			return self::$list;
		}
		$items = [];
		try {
			$items = array_merge(
				$items,
				self::installments(),
				self::pending_expenses(),
				self::gateway_items(),
				self::system_items()
			);
		} catch (\Throwable $e) {
			$items = [];
		}
		$rank = ['danger' => 0, 'warn' => 1, 'info' => 2];
		usort($items, function ($a, $b) use ($rank) {
			$r = ($rank[$a['level']] ?? 3) <=> ($rank[$b['level']] ?? 3);
			return 0 !== $r ? $r : strcmp((string) $a['date'], (string) $b['date']);
		});
		self::$list = $items;
		set_transient(self::CACHE_KEY, $items, 10 * MINUTE_IN_SECONDS);
		self::sync_log($items);
		return self::$list;
	}
	private static function cur() {
		return (string) Lemomiz_FD_Settings::get('currency_label', 'تومان');
	}
	private static function installments() {
		global $wpdb;
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		$range = Lemomiz_FD_Jalali::shamsi_month_range($cy, $cm);
		$end = substr($range['end'], 0, 10);
		$today = current_time('Y-m-d');
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$loans = Lemomiz_FD_Database::table('loans');
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT i.id, i.installment_no, i.due_date, i.amount, l.lender_name, l.loan_type FROM {$inst} i INNER JOIN {$loans} l ON l.id = i.loan_id WHERE i.status <> 'paid' AND i.due_date <= %s ORDER BY i.due_date ASC LIMIT 60",
				$end
			),
			ARRAY_A
		);
		$out = [];
		foreach ($rows as $r) {
			$late = (string) $r['due_date'] < $today;
			$lender = $r['lender_name'] ? $r['lender_name'] : 'تعهد';
			$out[] = [
				'key' => 'inst:' . (int) $r['id'],
				'level' => $late ? 'danger' : 'warn',
				'icon' => 'calendar',
				'title' => $late ? 'قسط سررسیدگذشته' : 'یادآوری پرداخت قسط',
				'desc' =>
					'«' .
					$lender .
					'»، قسط ' .
					Lemomiz_FD_Jalali::to_persian_digits((int) $r['installment_no']) .
					' به مبلغ ' .
					Lemomiz_FD_Jalali::money($r['amount']) .
					' ' .
					self::cur() .
					'، سررسید ' .
					Lemomiz_FD_Jalali::to_shamsi_string($r['due_date']),
				'link' => Lemomiz_FD_Admin_App::view_url('loans') . '#lmz-inst-' . (int) $r['id'],
				'link_label' => 'رفتن به قسط',
				'date' => (string) $r['due_date']
			];
		}
		return $out;
	}
	private static function pending_expenses() {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('expenses');
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, expense_date, amount, description FROM {$t} WHERE is_realized = 0 AND expense_date <= %s ORDER BY expense_date ASC LIMIT 40",
				current_time('Y-m-d')
			),
			ARRAY_A
		);
		$out = [];
		foreach ($rows as $r) {
			$g = explode('-', substr((string) $r['expense_date'], 0, 10));
			$j = Lemomiz_FD_Jalali::gregorian_to_jalali((int) $g[0], (int) ($g[1] ?? 1), (int) ($g[2] ?? 1));
			$out[] = [
				'key' => 'exp:' . (int) $r['id'],
				'level' => 'warn',
				'icon' => 'clock',
				'title' => 'هزینه در انتظار تأیید',
				'desc' =>
					'«' .
					($r['description'] ? $r['description'] : 'هزینه') .
					'»، ' .
					Lemomiz_FD_Jalali::money($r['amount']) .
					' ' .
					self::cur() .
					'، تاریخ ' .
					Lemomiz_FD_Jalali::to_shamsi_string($r['expense_date']) .
					'. هنوز «محقق» نشده و در حساب‌ها منظور نیست.',
				'link' =>
					Lemomiz_FD_Admin_App::view_url('expenses', (int) $j[0], (int) $j[1]) . '#lmz-exp-' . (int) $r['id'],
				'link_label' => 'رفتن به هزینه',
				'date' => (string) $r['expense_date']
			];
		}
		return $out;
	}
	private static function gateway_items() {
		$out = [];
		if (!class_exists('Lemomiz_FD_Gateway')) {
			return $out;
		}
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		$od = (float) Lemomiz_FD_Gateway::overdue_receivables();
		if ($od > 0) {
			$out[] = [
				'key' => 'gw-overdue',
				'level' => 'warn',
				'icon' => 'wallet',
				'title' => 'اقساط دریافت‌نشده‌ی درگاه‌ها',
				'desc' =>
					'مبلغ ' .
					Lemomiz_FD_Jalali::money($od) .
					' ' .
					self::cur() .
					' از اقساط درگاه‌های قسطی سررسید شده ولی دریافت آن ثبت نشده است.',
				'link' => Lemomiz_FD_Admin_App::view_url('gateways', $cy, $cm),
				'link_label' => 'تسویه و دریافت‌ها',
				'date' => current_time('Y-m-d')
			];
		}
		if (Lemomiz_FD_WooCommerce_Reader::is_active()) {
			$c2c = Lemomiz_FD_Gateway::card_to_card_orders($cy, $cm);
			$open = 0;
			foreach ($c2c as $c) {
				if (empty($c['rec']['account_id'])) {
					$open++;
				}
			}
			if ($open) {
				$out[] = [
					'key' => 'c2c:' . (int) $cy . '-' . (int) $cm,
					'level' => 'warn',
					'icon' => 'wallet',
					'title' => 'کارت به کارت بدون حساب واریز',
					'desc' =>
						Lemomiz_FD_Jalali::to_persian_digits($open) .
						' سفارش کارت به کارت در ' .
						Lemomiz_FD_Jalali::$months[(int) $cm] .
						' هنوز حساب واریزش مشخص نشده است.',
					'link' => Lemomiz_FD_Admin_App::view_url('gateways', $cy, $cm) . '#lmz-c2c',
					'link_label' => 'تعیین حساب',
					'date' => current_time('Y-m-d')
				];
			}
			$um = (array) Lemomiz_FD_Gateway::unmatched_orders($cy, $cm);
			if (!empty($um)) {
				$out[] = [
					'key' => 'gw-unmatched:' . (int) $cy . '-' . (int) $cm,
					'level' => 'info',
					'icon' => 'alert',
					'title' => 'سفارش بدون مدل درگاه',
					'desc' =>
						Lemomiz_FD_Jalali::to_persian_digits(count($um)) .
						' سفارش در ' .
						Lemomiz_FD_Jalali::$months[(int) $cm] .
						' به هیچ مدل درگاهی وصل نیست و در تسویه‌ها حساب نمی‌شود.',
					'link' => Lemomiz_FD_Admin_App::view_url('gateways', $cy, $cm) . '#lmz-gw-unmatched',
					'link_label' => 'بررسی سفارش‌ها',
					'date' => current_time('Y-m-d')
				];
			}
		}
		return $out;
	}
	private static function system_items() {
		$out = [];
		if (!Lemomiz_FD_WooCommerce_Reader::is_active()) {
			$out[] = [
				'key' => 'woo-inactive',
				'level' => 'danger',
				'icon' => 'store',
				'title' => 'ووکامرس فعال نیست',
				'desc' => 'بخش‌های فروش، محصولات و مشتریان تا فعال‌شدن ووکامرس داده‌ای نشان نمی‌دهند.',
				'link' => admin_url('plugins.php'),
				'link_label' => 'افزونه‌ها',
				'date' => current_time('Y-m-d')
			];
		}
		return $out;
	}
	public static function log() {
		$log = get_option(self::LOG_OPTION, []);
		return is_array($log) ? $log : [];
	}
	private static function sync_log($items) {
		$log = self::log();
		$now = current_time('mysql');
		$changed = false;
		$seen = [];
		foreach ($items as $it) {
			$k = $it['key'];
			$seen[$k] = true;
			$prev = $log[$k] ?? null;
			$entry = array_merge($it, ['first_seen' => $prev['first_seen'] ?? $now, 'resolved' => '']);
			if (
				!$prev ||
				$prev['desc'] !== $entry['desc'] ||
				!empty($prev['resolved']) ||
				$prev['title'] !== $entry['title'] ||
				$prev['level'] !== $entry['level']
			) {
				$changed = true;
			}
			$log[$k] = $entry;
		}
		foreach ($log as $k => $e) {
			if (!isset($seen[$k]) && empty($e['resolved'])) {
				$log[$k]['resolved'] = $now;
				$changed = true;
			}
		}
		if (count($log) > self::LOG_MAX) {
			uasort($log, function ($a, $b) {
				$ar = empty($a['resolved']) ? 1 : 0;
				$br = empty($b['resolved']) ? 1 : 0;
				if ($ar !== $br) {
					return $br <=> $ar;
				}
				return strcmp(
					(string) ($b['resolved'] ?: $b['first_seen']),
					(string) ($a['resolved'] ?: $a['first_seen'])
				);
			});
			$log = array_slice($log, 0, self::LOG_MAX, true);
			$changed = true;
		}
		if ($changed) {
			update_option(self::LOG_OPTION, $log, false);
		}
	}
	public static function read_map() {
		$m = get_user_meta(get_current_user_id(), self::READ_META, true);
		return is_array($m) ? $m : [];
	}
	public static function is_read($key) {
		$m = self::read_map();
		return isset($m[$key]);
	}
	public static function set_read($keys, $read = true) {
		$m = self::read_map();
		foreach ((array) $keys as $k) {
			$k = (string) $k;
			if ('' === $k) {
				continue;
			}
			if ($read) {
				$m[$k] = current_time('mysql');
			} else {
				unset($m[$k]);
			}
		}
		$valid = array_keys(self::log());
		$m = array_intersect_key($m, array_flip($valid));
		update_user_meta(get_current_user_id(), self::READ_META, $m);
	}
	public static function unread_count() {
		$n = 0;
		$m = self::read_map();
		foreach (self::active() as $it) {
			if (!isset($m[$it['key']])) {
				$n++;
			}
		}
		return $n;
	}
	public static function valid_key($key) {
		return (bool) preg_match('/^[a-z0-9:\-_]{1,60}$/', (string) $key);
	}
}
