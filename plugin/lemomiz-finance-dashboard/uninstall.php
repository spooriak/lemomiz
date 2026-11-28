<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit();
}
global $wpdb;
delete_option('lemomiz_fd_capability');
delete_option('lemomiz_fd_db_version');
delete_option('lemomiz_fd_migrated_170');
delete_option('lemomiz_fd_migrated_180');
delete_option('lemomiz_fd_migrated_190');
delete_option('lemomiz_fd_migrated_1110');
delete_option('lemomiz_fd_migrated_1120');
delete_option('lemomiz_fd_migrated_1130');
delete_option('lemomiz_fd_migrated_1180');
delete_option('lemomiz_fd_migrated_1195');
delete_option('lemomiz_fd_notif_log');
delete_option('lemomiz_fd_api_enabled');
delete_option('lemomiz_fd_api_key_id');
delete_option('lemomiz_fd_api_secret');
delete_option('lemomiz_fd_api_allowed_ips');
delete_option('lemomiz_fd_api_log');
delete_option('lemomiz_fd_license');
delete_transient('lemomiz_fd_notif_v1');
delete_metadata('user', 0, 'lemomiz_fd_notif_read', '', true);
$wpdb->query(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_lemomiz_fd_report_%' OR option_name LIKE '_transient_timeout_lemomiz_fd_report_%'"
);
$wpdb->query(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_lfd\\_%' OR option_name LIKE '\\_transient\\_timeout\\_lfd\\_%'"
);
if (defined('LEMOMIZ_FD_DROP_TABLES') && LEMOMIZ_FD_DROP_TABLES) {
	$tables = [
		'expenses',
		'rnd',
		'loans',
		'loan_payments',
		'loan_installments',
		'partner_transactions',
		'settings',
		'product_costs',
		'production',
		'stock_logs',
		'customer_meta',
		'monthly_settings',
		'payment_models',
		'payment_receivables',
		'gateway_monthly_settlements',
		'personnel',
		'personnel_payments',
		'fin_spaces',
		'fin_accounts',
		'fin_tx',
		'invoices'
	];
	foreach ($tables as $t) {
		$name = $wpdb->prefix . 'lemomiz_finance_' . $t;
		$wpdb->query("DROP TABLE IF EXISTS {$name}");
	}
}
