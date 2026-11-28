<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Monthly_Settings {
	private static $cache = [];
	public static function defaults() {
		$g = Lemomiz_FD_Settings::all();
		return [
			'salaries' => [],
			'reserve_production_percent' => isset($g['reserve_production_pct'])
				? (float) $g['reserve_production_pct']
				: 25,
			'reserve_rnd_percent' => isset($g['reserve_rnd_pct']) ? (float) $g['reserve_rnd_pct'] : 5,
			'reserve_growth_percent' => isset($g['reserve_growth_pct']) ? (float) $g['reserve_growth_pct'] : 10
		];
	}
	public static function get($jy, $jm) {
		$jy = (int) $jy;
		$jm = (int) $jm;
		$key = $jy . '_' . $jm;
		if (isset(self::$cache[$key])) {
			return self::$cache[$key];
		}
		global $wpdb;
		$table = Lemomiz_FD_Database::table('monthly_settings');
		$ord = $jy * 12 + $jm;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE (jalali_year * 12 + jalali_month) <= %d ORDER BY (jalali_year * 12 + jalali_month) DESC LIMIT 1",
				$ord
			),
			ARRAY_A
		);
		$defaults = self::defaults();
		if ($row) {
			$out = [
				'salaries' =>
					!empty($row['salaries_json']) && is_array(json_decode($row['salaries_json'], true))
						? json_decode($row['salaries_json'], true)
						: [],
				'reserve_production_percent' => (float) $row['reserve_production_percent'],
				'reserve_rnd_percent' => (float) $row['reserve_rnd_percent'],
				'reserve_growth_percent' => (float) $row['reserve_growth_percent']
			];
		} else {
			$out = $defaults;
		}
		self::$cache[$key] = $out;
		return $out;
	}
	public static function get_exact($jy, $jm) {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('monthly_settings');
		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM {$table} WHERE jalali_year = %d AND jalali_month = %d", (int) $jy, (int) $jm),
			ARRAY_A
		);
		return $row ? $row : null;
	}
	public static function save($jy, $jm, $data) {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('monthly_settings');
		$now = current_time('mysql');
		$row = [
			'jalali_year' => (int) $jy,
			'jalali_month' => (int) $jm,
			'salaries_json' => wp_json_encode(isset($data['salaries']) ? (array) $data['salaries'] : []),
			'reserve_production_percent' => (float) $data['reserve_production_percent'],
			'reserve_rnd_percent' => (float) $data['reserve_rnd_percent'],
			'reserve_growth_percent' => (float) $data['reserve_growth_percent'],
			'updated_at' => $now
		];
		$fmt = ['%d', '%d', '%s', '%f', '%f', '%f', '%s'];
		$existing = $wpdb->get_var(
			$wpdb->prepare("SELECT id FROM {$table} WHERE jalali_year = %d AND jalali_month = %d", (int) $jy, (int) $jm)
		);
		if ($existing) {
			$wpdb->update($table, $row, ['id' => (int) $existing], $fmt, ['%d']);
		} else {
			$row['created_at'] = $now;
			$fmt[] = '%s';
			$wpdb->insert($table, $row, $fmt);
		}
		self::$cache = [];
	}
	public static function all_rows() {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('monthly_settings');
		return $wpdb->get_results("SELECT * FROM {$table} ORDER BY jalali_year DESC, jalali_month DESC", ARRAY_A);
	}
}
