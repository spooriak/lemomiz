<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Database {
	public static function table($name) {
		global $wpdb;
		return $wpdb->prefix . 'lemomiz_finance_' . $name;
	}
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$expenses = self::table('expenses');
		$rnd = self::table('rnd');
		$loans = self::table('loans');
		$lpay = self::table('loan_payments');
		$linst = self::table('loan_installments');
		$ptx = self::table('partner_transactions');
		$settings = self::table('settings');
		$pcosts = self::table('product_costs');
		$prod = self::table('production');
		$slogs = self::table('stock_logs');
		$cmeta = self::table('customer_meta');
		$msettings = self::table('monthly_settings');
		$sql = [];
		$sql[] = "CREATE TABLE {$expenses} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			expense_date DATE NOT NULL,
			category VARCHAR(50) NOT NULL DEFAULT 'other',
			description TEXT NULL,
			amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			payer VARCHAR(20) NOT NULL DEFAULT 'business',
			payment_source VARCHAR(30) NOT NULL DEFAULT 'business',
			paid_to VARCHAR(191) NULL,
			account_id BIGINT UNSIGNED NULL,
			source_ref VARCHAR(60) NULL,
			is_realized TINYINT(1) NOT NULL DEFAULT 1,
			note TEXT NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_account (account_id),
			KEY idx_ref (source_ref),
			KEY idx_date (expense_date),
			KEY idx_category (category),
			KEY idx_payer (payer),
			KEY idx_source (payment_source)
		) {$charset};";
		$sql[] = "CREATE TABLE {$rnd} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			rnd_date DATE NOT NULL,
			title VARCHAR(191) NOT NULL,
			amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			payment_source VARCHAR(30) NOT NULL DEFAULT 'business',
			description TEXT NULL,
			note TEXT NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_date (rnd_date),
			KEY idx_source (payment_source)
		) {$charset};";
		$sql[] = "CREATE TABLE {$loans} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			loan_date DATE NOT NULL,
			lender_type VARCHAR(20) NOT NULL DEFAULT 'external',
			lender_partner_key VARCHAR(20) NULL,
			lender_name VARCHAR(191) NULL,
			amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			loan_type VARCHAR(50) NULL,
			rate DECIMAL(8,2) NOT NULL DEFAULT 0,
			total_repayment DECIMAL(20,2) NOT NULL DEFAULT 0,
			repayment_months INT NOT NULL DEFAULT 0,
			monthly_installment DECIMAL(20,2) NOT NULL DEFAULT 0,
			repayment_start DATE NULL,
			repayment_end DATE NULL,
			repayment_status VARCHAR(30) NULL,
			repayment_plan TEXT NULL,
			repaid_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			balance DECIMAL(20,2) NOT NULL DEFAULT 0,
			icon VARCHAR(30) NULL,
			account_id BIGINT UNSIGNED NULL,
			note TEXT NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_date (loan_date),
			KEY idx_lender (lender_type),
			KEY idx_partner (lender_partner_key)
		) {$charset};";
		$sql[] = "CREATE TABLE {$lpay} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			loan_id BIGINT UNSIGNED NOT NULL,
			payment_date DATE NOT NULL,
			amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			note TEXT NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_loan (loan_id),
			KEY idx_date (payment_date)
		) {$charset};";
		$sql[] = "CREATE TABLE {$linst} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			loan_id BIGINT UNSIGNED NOT NULL,
			installment_no INT NOT NULL DEFAULT 0,
			due_date DATE NOT NULL,
			amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
			paid_date DATE NULL,
			paid_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			account_id BIGINT UNSIGNED NULL,
			note TEXT NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_loan (loan_id),
			KEY idx_due (due_date),
			KEY idx_acc (account_id),
			KEY idx_status (status)
		) {$charset};";
		$sql[] = "CREATE TABLE {$ptx} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			transaction_date DATE NOT NULL,
			partner_key VARCHAR(20) NOT NULL,
			transaction_type VARCHAR(40) NOT NULL,
			amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			source_type VARCHAR(20) NOT NULL DEFAULT 'manual',
			source_id BIGINT UNSIGNED NULL,
			note TEXT NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_date (transaction_date),
			KEY idx_partner (partner_key),
			KEY idx_source (source_type, source_id)
		) {$charset};";
		$sql[] = "CREATE TABLE {$settings} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			setting_key VARCHAR(100) NOT NULL,
			setting_value LONGTEXT NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uk_key (setting_key)
		) {$charset};";
		$sql[] = "CREATE TABLE {$pcosts} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			woo_product_id BIGINT UNSIGNED NOT NULL,
			parent_product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			cost_items_json TEXT NULL,
			material_cost DECIMAL(20,2) NOT NULL DEFAULT 0,
			production_cost DECIMAL(20,2) NOT NULL DEFAULT 0,
			packaging_cost DECIMAL(20,2) NOT NULL DEFAULT 0,
			shipping_cost DECIMAL(20,2) NOT NULL DEFAULT 0,
			financial_category VARCHAR(100) NULL,
			low_stock_threshold INT NOT NULL DEFAULT 0,
			internal_note TEXT NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uk_product (woo_product_id)
		) {$charset};";
		$sql[] = "CREATE TABLE {$prod} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			stage VARCHAR(30) NOT NULL DEFAULT 'conversion',
			title VARCHAR(191) NULL,
			woo_product_id BIGINT UNSIGNED NULL,
			variation_id BIGINT UNSIGNED NULL,
			produced_quantity INT NOT NULL DEFAULT 0,
			unit VARCHAR(30) NULL,
			production_date DATE NOT NULL,
			material_cost DECIMAL(20,2) NOT NULL DEFAULT 0,
			labor_cost DECIMAL(20,2) NOT NULL DEFAULT 0,
			packaging_cost DECIMAL(20,2) NOT NULL DEFAULT 0,
			cost DECIMAL(20,2) NOT NULL DEFAULT 0,
			payment_source VARCHAR(30) NOT NULL DEFAULT 'business',
			stage_status VARCHAR(30) NOT NULL DEFAULT 'done',
			note TEXT NULL,
			applied_to_stock TINYINT(1) NOT NULL DEFAULT 0,
			stock_log_id BIGINT UNSIGNED NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_product (woo_product_id),
			KEY idx_stage (stage),
			KEY idx_date (production_date)
		) {$charset};";
		$sql[] = "CREATE TABLE {$slogs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			woo_product_id BIGINT UNSIGNED NOT NULL,
			variation_id BIGINT UNSIGNED NULL,
			product_name_snapshot VARCHAR(191) NULL,
			old_stock INT NULL,
			produced_quantity INT NOT NULL DEFAULT 0,
			new_stock INT NULL,
			direction VARCHAR(10) NOT NULL DEFAULT 'add',
			applied_to_woocommerce TINYINT(1) NOT NULL DEFAULT 0,
			user_id BIGINT UNSIGNED NULL,
			note TEXT NULL,
			created_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_product (woo_product_id),
			KEY idx_date (created_at)
		) {$charset};";
		$sql[] = "CREATE TABLE {$cmeta} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			customer_key VARCHAR(191) NOT NULL,
			order_id BIGINT UNSIGNED NULL,
			acquisition_source VARCHAR(50) NULL,
			note TEXT NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_customer (customer_key)
		) {$charset};";
		$sql[] = "CREATE TABLE {$msettings} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			jalali_year INT NOT NULL,
			jalali_month INT NOT NULL,
			share_pouria DECIMAL(8,2) NOT NULL DEFAULT 50,
			share_pedram DECIMAL(8,2) NOT NULL DEFAULT 50,
			salary_pouria DECIMAL(20,2) NOT NULL DEFAULT 0,
			salary_pedram DECIMAL(20,2) NOT NULL DEFAULT 0,
			reserve_production_percent DECIMAL(8,2) NOT NULL DEFAULT 25,
			reserve_rnd_percent DECIMAL(8,2) NOT NULL DEFAULT 5,
			reserve_growth_percent DECIMAL(8,2) NOT NULL DEFAULT 10,
			salaries_json TEXT NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uk_period (jalali_year, jalali_month)
		) {$charset};";
		$pmodels = self::table('payment_models');
		$precv = self::table('payment_receivables');
		$sql[] = "CREATE TABLE {$pmodels} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(191) NOT NULL,
			match_keywords TEXT NULL,
			gateway_id VARCHAR(100) NULL,
			account_id BIGINT UNSIGNED NULL,
			payment_type VARCHAR(20) NOT NULL DEFAULT 'installment',
			installment_count INT NOT NULL DEFAULT 1,
			fee_percent DECIMAL(6,3) NOT NULL DEFAULT 0,
			split_type VARCHAR(20) NOT NULL DEFAULT 'equal',
			custom_splits_json TEXT NULL,
			interval_type VARCHAR(20) NOT NULL DEFAULT 'monthly',
			interval_days INT NOT NULL DEFAULT 30,
			settlement_day INT NOT NULL DEFAULT 1,
			start_type VARCHAR(20) NOT NULL DEFAULT 'next_month',
			start_after_days INT NOT NULL DEFAULT 0,
			date_start DATE NULL,
			date_end DATE NULL,
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_active (is_active),
			KEY idx_range (date_start, date_end)
		) {$charset};";
		$sql[] = "CREATE TABLE {$precv} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT UNSIGNED NOT NULL,
			order_number VARCHAR(50) NULL,
			payment_model_id BIGINT UNSIGNED NULL,
			gateway_name VARCHAR(191) NULL,
			installment_number INT NOT NULL DEFAULT 1,
			total_installments INT NOT NULL DEFAULT 1,
			order_total DECIMAL(20,2) NOT NULL DEFAULT 0,
			order_date DATE NULL,
			gross_installment_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			fee_percent DECIMAL(6,3) NOT NULL DEFAULT 0,
			fee_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			net_expected_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			due_date DATE NOT NULL,
			paid_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
			actual_paid_amount DECIMAL(20,2) NULL,
			actual_paid_date DATE NULL,
			difference_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			settlement_id BIGINT UNSIGNED NULL,
			account_id BIGINT UNSIGNED NULL,
			note TEXT NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_order (order_id),
			KEY idx_model (payment_model_id),
			KEY idx_due (due_date),
			KEY idx_status (paid_status),
			KEY idx_settlement (settlement_id),
			UNIQUE KEY uk_order_inst (order_id, installment_number)
		) {$charset};";
		$msettle = self::table('gateway_monthly_settlements');
		$sql[] = "CREATE TABLE {$msettle} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			jalali_year INT NOT NULL,
			jalali_month INT NOT NULL,
			gateway_key VARCHAR(191) NOT NULL,
			payment_model_id BIGINT UNSIGNED NULL,
			expected_gross_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			gateway_fee_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			expected_net_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			extra_transaction_fee DECIMAL(20,2) NOT NULL DEFAULT 0,
			actual_received_amount DECIMAL(20,2) NULL,
			difference_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			settlement_status VARCHAR(20) NOT NULL DEFAULT 'unsettled',
			account_id BIGINT UNSIGNED NULL,
			actual_received_date DATE NULL,
			note TEXT NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_period (jalali_year, jalali_month),
			KEY idx_model (payment_model_id),
			UNIQUE KEY uk_period_model (jalali_year, jalali_month, payment_model_id)
		) {$charset};";
		$t_personnel = self::table('personnel');
		$sql[] = "CREATE TABLE {$t_personnel} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			full_name VARCHAR(191) NOT NULL,
			role VARCHAR(100) NULL,
			monthly_salary DECIMAL(20,2) NOT NULL DEFAULT 0,
			start_date DATE NULL,
			end_date DATE NULL,
			account_id BIGINT UNSIGNED NULL,
			space_id BIGINT UNSIGNED NULL,
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			note TEXT NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_active (is_active)
		) {$charset};";
		$t_personnel_payments = self::table('personnel_payments');
		$sql[] = "CREATE TABLE {$t_personnel_payments} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			personnel_id BIGINT UNSIGNED NOT NULL,
			jalali_year INT NOT NULL,
			jalali_month INT NOT NULL,
			pay_date DATE NOT NULL,
			amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			account_id BIGINT UNSIGNED NULL,
			to_account_id BIGINT UNSIGNED NULL,
			note TEXT NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_person (personnel_id),
			KEY idx_period (jalali_year, jalali_month),
			KEY idx_account (account_id)
		) {$charset};";
		$t_fin_spaces = self::table('fin_spaces');
		$sql[] = "CREATE TABLE {$t_fin_spaces} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(191) NOT NULL,
			space_type VARCHAR(20) NOT NULL DEFAULT 'business',
			note TEXT NULL,
			sort_order INT NOT NULL DEFAULT 0,
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id)
		) {$charset};";
		$t_fin_accounts = self::table('fin_accounts');
		$sql[] = "CREATE TABLE {$t_fin_accounts} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			space_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			name VARCHAR(191) NOT NULL,
			account_type VARCHAR(20) NOT NULL DEFAULT 'bank',
			bank_name VARCHAR(100) NULL,
			opening_balance DECIMAL(20,2) NOT NULL DEFAULT 0,
			opening_date DATE NULL,
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			note TEXT NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_space (space_id)
		) {$charset};";
		$t_fin_tx = self::table('fin_tx');
		$sql[] = "CREATE TABLE {$t_fin_tx} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			tx_date DATE NOT NULL,
			tx_type VARCHAR(20) NOT NULL DEFAULT 'deposit',
			account_id BIGINT UNSIGNED NOT NULL,
			to_account_id BIGINT UNSIGNED NULL,
			amount DECIMAL(20,2) NOT NULL DEFAULT 0,
			title VARCHAR(191) NULL,
			note TEXT NULL,
			purpose VARCHAR(30) NULL,
			person_id BIGINT UNSIGNED NULL,
			loan_id BIGINT UNSIGNED NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY idx_date (tx_date),
			KEY idx_account (account_id),
			KEY idx_to (to_account_id)
		) {$charset};";
		$t_inv = self::table('invoices');
		$sql[] = "CREATE TABLE {$t_inv} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT UNSIGNED NOT NULL,
			kind VARCHAR(10) NOT NULL DEFAULT 'invoice',
			jy INT NOT NULL,
			seq INT UNSIGNED NOT NULL,
			number VARCHAR(30) NOT NULL,
			issue_date DATE NOT NULL,
			data_json LONGTEXT NULL,
			created_by BIGINT UNSIGNED NULL,
			created_at DATETIME NULL,
			updated_at DATETIME NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uk_number (number),
			KEY idx_kind_year (kind, jy),
			UNIQUE KEY uk_order_kind (order_id, kind)
		) {$charset};";
		foreach ($sql as $statement) {
			dbDelta($statement);
		}
	}
}
