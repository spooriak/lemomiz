<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Plugin {
	private static $instance = null;
	public $admin_app;
	public static function instance() {
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}
	private function __construct() {
		$this->maybe_upgrade_db();
		Lemomiz_FD_Api::init();
		Lemomiz_FD_Pwa::init();
		if (is_admin()) {
			$this->admin_app = new Lemomiz_FD_Admin_App();
			$this->admin_app->init();
			Lemomiz_FD_Ajax::init();
			Lemomiz_FD_Export::init();
			Lemomiz_FD_Invoice::init();
			add_filter('plugin_action_links_' . LEMOMIZ_FD_BASENAME, [$this, 'action_links']);
			add_action('admin_notices', [$this, 'woocommerce_notice']);
		}
	}
	public function woocommerce_notice() {
		if (Lemomiz_FD_WooCommerce_Reader::is_active()) {
			return;
		}
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (!$screen || false === strpos((string) $screen->id, LEMOMIZ_FD_SLUG)) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>مالی لمومیز:</strong> ووکامرس فعال نیست. بخش‌های فروش، مشتریان و موجودی تا زمان فعال‌شدن ووکامرس خالی نمایش داده می‌شوند. سایر بخش‌های مالی (هزینه، وام، پرسنل، فضای مالی، ذخایر) کار می‌کنند.</p></div>';
	}
	private function maybe_upgrade_db() {
		$current = get_option('lemomiz_fd_db_version', '');
		if ($current !== LEMOMIZ_FD_VERSION) {
			Lemomiz_FD_Database::create_tables();
			Lemomiz_FD_Settings::seed_defaults();
			if (class_exists('Lemomiz_FD_Gateway')) {
				Lemomiz_FD_Gateway::seed_default_models();
			}
			if (class_exists('Lemomiz_FD_Migrate')) {
				Lemomiz_FD_Migrate::run();
			}
			self::cleanup_orphans();
			update_option('lemomiz_fd_db_version', LEMOMIZ_FD_VERSION);
		}
	}
	private static function cleanup_orphans() {
		global $wpdb;
		$loans = Lemomiz_FD_Database::table('loans');
		$inst = Lemomiz_FD_Database::table('loan_installments');
		$lpay = Lemomiz_FD_Database::table('loan_payments');
		$wpdb->query("DELETE FROM {$inst} WHERE loan_id NOT IN (SELECT id FROM {$loans})");
		$wpdb->query("DELETE FROM {$lpay} WHERE loan_id NOT IN (SELECT id FROM {$loans})");
		if (class_exists('Lemomiz_FD_Calculator')) {
			Lemomiz_FD_Calculator::flush_all_cache();
		}
	}
	public function action_links($links) {
		$url = admin_url('admin.php?page=' . LEMOMIZ_FD_SLUG);
		$link = '<a href="' . esc_url($url) . '">ورود به پنل مالی</a>';
		array_unshift($links, $link);
		return $links;
	}
}
