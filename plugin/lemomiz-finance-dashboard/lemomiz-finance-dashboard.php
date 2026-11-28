<?php
/**
 * Plugin Name:       Lemomiz Finance Dashboard
 * Plugin URI:        https://lemomiz.com
 * Description:       Private finance and management dashboard for Lemomiz. Lightweight, admin-only, connected to WooCommerce (read-only except stock updates when production is recorded).
 * Version:           1.19.7
 * Author:            spooriak
 * Text Domain:       lemomiz-finance
 * Requires PHP:      7.4
 * Requires at least: 5.8
 *
 * @package LemomizFinanceDashboard
 */
if (!defined('ABSPATH')) {
	exit();
}
define('LEMOMIZ_FD_VERSION', '1.19.7');
define('LEMOMIZ_FD_FILE', __FILE__);
define('LEMOMIZ_FD_DIR', plugin_dir_path(__FILE__));
define('LEMOMIZ_FD_URL', plugin_dir_url(__FILE__));
define('LEMOMIZ_FD_BASENAME', plugin_basename(__FILE__));
define('LEMOMIZ_FD_SLUG', 'lemomiz-finance');
require_once LEMOMIZ_FD_DIR . 'includes/class-security.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-license.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-jalali.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-ui.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-translit.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-database.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-settings.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-monthly-settings.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-woocommerce-reader.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-stock-manager.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-calculator.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-gateway.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-finspace.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-personnel.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-notifications.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-insights.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-migrate.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-customers.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-export.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-invoice.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-pwa.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-ajax.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-api.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-api-events.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-admin-app.php';
require_once LEMOMIZ_FD_DIR . 'includes/class-plugin.php';
function lemomiz_fd_activate() {
	require_once LEMOMIZ_FD_DIR . 'includes/class-database.php';
	Lemomiz_FD_Database::create_tables();
	Lemomiz_FD_Settings::seed_defaults();
	Lemomiz_FD_Migrate::run();
	update_option('lemomiz_fd_db_version', LEMOMIZ_FD_VERSION);
}
register_activation_hook(__FILE__, 'lemomiz_fd_activate');
function lemomiz_fd_deactivate() {
	Lemomiz_FD_Calculator::flush_all_cache();
}
register_deactivation_hook(__FILE__, 'lemomiz_fd_deactivate');
function lemomiz_fd() {
	return Lemomiz_FD_Plugin::instance();
}
add_action('plugins_loaded', 'lemomiz_fd');
add_action('woocommerce_order_status_changed', ['Lemomiz_FD_Gateway', 'on_order_event'], 20, 1);
add_action('woocommerce_checkout_order_processed', ['Lemomiz_FD_Gateway', 'on_order_event'], 20, 1);
