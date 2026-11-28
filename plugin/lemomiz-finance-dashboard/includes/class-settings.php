<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Settings {
	private static $cache = null;
	public static function defaults() {
		return [
			'ownership_pouria' => 50,
			'ownership_pedram' => 50,
			'salary_pouria' => 0,
			'salary_pedram' => 0,
			'reserve_production_pct' => 25,
			'reserve_rnd_pct' => 5,
			'reserve_growth_pct' => 10,
			'reserve_production_open' => 0,
			'reserve_rnd_open' => 0,
			'reserve_growth_open' => 0,
			'calc_basis' => 'cash',
			'valid_order_statuses' =>
				'completed,processing,delivery-tipax,on-hold,delivery-courier,bslm-completed,delivery-post',
			'currency_label' => 'تومان',
			'cash_balance' => 0,
			'receivables' => 0,
			'logo_id' => 0,
			'sender_name' => 'لمومیز',
			'sender_phone' => '',
			'sender_city' => '',
			'sender_address' => '',
			'sender_postcode' => '',
			'sender_web' => 'lemomiz.com',
			'sender_note' => '',
			'sender_sapost' => '',
			'sender_national_id' => '',
			'sender_messenger' => '',
			'wholesale_tiers' => '[{"min":50,"pct":20},{"min":100,"pct":30},{"min":1000,"pct":40}]',
			'wholesale_cfg' => ''
		];
	}
	public static function seed_defaults() {
		$defaults = self::defaults();
		foreach ($defaults as $key => $value) {
			if (null === self::get_raw($key)) {
				self::set($key, $value);
			}
		}
		if (false === get_option('lemomiz_fd_capability', false)) {
			add_option('lemomiz_fd_capability', 'manage_woocommerce');
		}
	}
	public static function safe_unserialize($value) {
		if (!is_string($value) || !is_serialized($value)) {
			return $value;
		}
		$out = @unserialize(trim($value), ['allowed_classes' => false]);
		return false === $out && 'b:0;' !== trim($value) ? '' : $out;
	}
	public static function all() {
		if (null !== self::$cache) {
			return self::$cache;
		}
		global $wpdb;
		$table = Lemomiz_FD_Database::table('settings');
		$rows = $wpdb->get_results("SELECT setting_key, setting_value FROM {$table}", ARRAY_A);
		$out = self::defaults();
		if ($rows) {
			foreach ($rows as $row) {
				$out[$row['setting_key']] = self::safe_unserialize($row['setting_value']);
			}
		}
		self::$cache = $out;
		return $out;
	}
	public static function get($key, $fallback = null) {
		$all = self::all();
		if (isset($all[$key])) {
			return $all[$key];
		}
		return $fallback;
	}
	private static function get_raw($key) {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('settings');
		return $wpdb->get_var($wpdb->prepare("SELECT setting_value FROM {$table} WHERE setting_key = %s", $key));
	}
	public static function set($key, $value) {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('settings');
		$value = maybe_serialize($value);
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (setting_key, setting_value, updated_at) VALUES (%s, %s, %s)
				 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)",
				$key,
				$value,
				current_time('mysql')
			)
		);
		self::$cache = null;
	}
	public static function valid_statuses() {
		$raw = (string) self::get('valid_order_statuses', 'completed,processing');
		$parts = array_filter(array_map('trim', explode(',', $raw)));
		$out = [];
		foreach ($parts as $p) {
			$p = sanitize_title($p);
			if ('' === $p) {
				continue;
			}
			$out[] = 0 === strpos($p, 'wc-') ? $p : 'wc-' . $p;
		}
		$out = array_values(array_unique($out));
		return $out ? $out : ['wc-completed', 'wc-processing'];
	}
}
