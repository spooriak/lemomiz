<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Security {
	const NONCE_ACTION = 'lemomiz_fd_nonce';
	public static function capability() {
		$cap = get_option('lemomiz_fd_capability', '');
		if (empty($cap)) {
			$cap = 'manage_woocommerce';
		}
		if ('manage_woocommerce' === $cap && !self::is_woocommerce_active()) {
			$cap = 'manage_options';
		}
		return apply_filters('lemomiz_fd_capability', $cap);
	}
	public static function require_capability() {
		if (!current_user_can(self::capability())) {
			wp_die(esc_html__('شما اجازه دسترسی به این بخش را ندارید.', 'lemomiz-finance'), 403);
		}
	}
	public static function can() {
		return current_user_can(self::capability());
	}
	public static function nonce() {
		return wp_create_nonce(self::NONCE_ACTION);
	}
	public static function verify_ajax_nonce() {
		if (!check_ajax_referer(self::NONCE_ACTION, 'nonce', false)) {
			wp_send_json_error(['message' => 'nonce نامعتبر است.'], 403);
		}
	}
	public static function verify_request_nonce($field = '_wpnonce') {
		$nonce = isset($_REQUEST[$field]) ? sanitize_text_field(wp_unslash($_REQUEST[$field])) : '';
		if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
			wp_die(esc_html__('درخواست نامعتبر است.', 'lemomiz-finance'), 403);
		}
	}
	public static function is_woocommerce_active() {
		return class_exists('WooCommerce');
	}
	public static function amount($value) {
		$value = self::to_latin_digits((string) $value);
		$value = str_replace([',', '٬', ' ', '،'], '', $value);
		$value = str_replace(['٫', '/'], '.', $value);
		return round((float) $value, 2);
	}
	public static function int($value) {
		$value = self::to_latin_digits((string) $value);
		return (int) preg_replace('/[^\-0-9]/', '', $value);
	}
	public static function text($value) {
		return sanitize_text_field(wp_unslash((string) $value));
	}
	public static function textarea($value) {
		return sanitize_textarea_field(wp_unslash((string) $value));
	}
	public static function key_value($value, $allowed, $fallback = '') {
		$value = sanitize_text_field(wp_unslash((string) $value));
		return in_array($value, $allowed, true) ? $value : $fallback;
	}
	public static function to_latin_digits($string) {
		$fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
		$ar = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
		$en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
		return str_replace(array_merge($fa, $ar), array_merge($en, $en), $string);
	}
}
