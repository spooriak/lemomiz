<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Personnel {
	private static $people_cache = null;
	public static function default_roles() {
		return [
			'موسس',
			'هم‌بنیان‌گذار',
			'مدیرعامل',
			'مدیر مالی',
			'مدیر عملیات',
			'مدیر فروش',
			'مدیر بازاریابی',
			'مدیر تولید',
			'کارشناس فروش',
			'کارشناس پشتیبانی',
			'حسابدار',
			'طراح',
			'تولیدکننده محتوا',
			'اپراتور تولید',
			'انباردار',
			'کارآموز'
		];
	}
	public static function roles() {
		$raw = Lemomiz_FD_Settings::get('personnel_roles', '');
		$arr = is_string($raw) && '' !== $raw ? json_decode($raw, true) : (is_array($raw) ? $raw : null);
		if (!is_array($arr) || empty($arr)) {
			return self::default_roles();
		}
		return array_values(array_filter(array_map('strval', $arr), 'strlen'));
	}
	public static function all($active_only = false) {
		if (null === self::$people_cache) {
			global $wpdb;
			$t = Lemomiz_FD_Database::table('personnel');
			self::$people_cache = (array) $wpdb->get_results(
				"SELECT * FROM {$t} ORDER BY is_active DESC, id ASC",
				ARRAY_A
			);
		}
		if (!$active_only) {
			return self::$people_cache;
		}
		return array_values(
			array_filter(self::$people_cache, function ($p) {
				return (int) $p['is_active'] === 1;
			})
		);
	}
	public static function flush() {
		self::$people_cache = null;
	}
	public static function is_employed_in($p, $jy, $jm) {
		$rg = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$ms = substr($rg['start'], 0, 10);
		$me = substr($rg['end'], 0, 10);
		if (!empty($p['start_date']) && '0000-00-00' !== $p['start_date'] && $p['start_date'] > $me) {
			return false;
		}
		if (!empty($p['end_date']) && '0000-00-00' !== $p['end_date'] && $p['end_date'] < $ms) {
			return false;
		}
		return true;
	}
	public static function salary_accrued($p) {
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		$start =
			!empty($p['start_date']) && '0000-00-00' !== $p['start_date']
				? (string) $p['start_date']
				: (!empty($p['created_at'])
					? substr((string) $p['created_at'], 0, 10)
					: '');
		if ('' === $start) {
			return 0.0;
		}
		$g = explode('-', $start);
		$j = Lemomiz_FD_Jalali::gregorian_to_jalali((int) $g[0], (int) $g[1], (int) $g[2]);
		$y = (int) $j[0];
		$m = (int) $j[1];
		$sum = 0.0;
		$guard = 0;
		while (($y < (int) $cy || ($y === (int) $cy && $m <= (int) $cm)) && $guard++ < 240) {
			$sum += self::salary_for($p, $y, $m);
			$m++;
			if ($m > 12) {
				$m = 1;
				$y++;
			}
		}
		return $sum;
	}
	public static function salary_for($p, $jy, $jm) {
		if (!self::is_employed_in($p, $jy, $jm)) {
			return 0.0;
		}
		$ms = Lemomiz_FD_Monthly_Settings::get($jy, $jm);
		$id = (string) (int) $p['id'];
		if (isset($ms['salaries']) && is_array($ms['salaries']) && array_key_exists($id, $ms['salaries'])) {
			return (float) $ms['salaries'][$id];
		}
		return (float) $p['monthly_salary'];
	}
	public static function month_total($jy, $jm) {
		$sum = 0.0;
		foreach (self::all() as $p) {
			$sum += self::salary_for($p, $jy, $jm);
		}
		return $sum;
	}
	public static function payments_for_month($jy, $jm) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('personnel_payments');
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$t} WHERE jalali_year = %d AND jalali_month = %d ORDER BY pay_date DESC, id DESC",
				(int) $jy,
				(int) $jm
			),
			ARRAY_A
		);
	}
	public static function month_summary($jy, $jm) {
		$paid = [];
		foreach (self::payments_for_month($jy, $jm) as $pay) {
			$pid = (int) $pay['personnel_id'];
			$paid[$pid] = ($paid[$pid] ?? 0) + (float) $pay['amount'];
		}
		$rows = [];
		$tot = ['salary' => 0.0, 'paid' => 0.0, 'remaining' => 0.0];
		foreach (self::all() as $p) {
			$pid = (int) $p['id'];
			$sal = self::salary_for($p, $jy, $jm);
			$pd = $paid[$pid] ?? 0.0;
			if (!self::is_employed_in($p, $jy, $jm) && $pd <= 0) {
				continue;
			}
			$rem = $sal - $pd;
			$rows[] = ['person' => $p, 'salary' => $sal, 'paid' => $pd, 'remaining' => $rem];
			$tot['salary'] += $sal;
			$tot['paid'] += $pd;
			$tot['remaining'] += max(0, $rem);
		}
		return ['rows' => $rows, 'totals' => $tot];
	}
}
