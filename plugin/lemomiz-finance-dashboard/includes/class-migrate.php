<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Migrate {
	const OPTION = 'lemomiz_fd_migrated_170';
	public static function run() {
		self::run_170();
		self::run_180();
		self::run_190();
		self::run_1110();
		self::run_1120();
		self::run_1130();
		self::run_1180();
		self::run_1195();
	}
	public static function run_1195() {
		if (get_option('lemomiz_fd_migrated_1195')) {
			return;
		}
		global $wpdb;
		$t = Lemomiz_FD_Database::table('invoices');
		$wpdb->suppress_errors(true);
		$wpdb->query("ALTER TABLE {$t} DROP INDEX uk_seq");
		$wpdb->suppress_errors(false);
		update_option('lemomiz_fd_migrated_1195', 1);
	}
	public static function run_1180() {
		if (get_option('lemomiz_fd_migrated_1180')) {
			return;
		}
		global $wpdb;
		$ex = Lemomiz_FD_Database::table('expenses');
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$ex} SET description = REPLACE(description, %s, %s) WHERE source_ref IS NOT NULL AND source_ref <> ''",
				' ' . "\u{2014}" . ' ',
				'، '
			)
		);
		update_option('lemomiz_fd_migrated_1180', 1);
	}
	public static function run_1130() {
		if (get_option('lemomiz_fd_migrated_1130')) {
			return;
		}
		$city = trim((string) Lemomiz_FD_Settings::get('sender_city', ''));
		$addr = trim((string) Lemomiz_FD_Settings::get('sender_address', ''));
		if ('' !== $city && false === strpos($addr, $city)) {
			Lemomiz_FD_Settings::set('sender_address', '' === $addr ? $city : $city . '، ' . $addr);
		}
		Lemomiz_FD_Settings::set('sender_city', '');
		update_option('lemomiz_fd_migrated_1130', 1);
	}
	public static function run_1120() {
		if (get_option('lemomiz_fd_migrated_1120')) {
			return;
		}
		global $wpdb;
		Lemomiz_FD_Personnel::flush();
		$linked = [];
		$ts = Lemomiz_FD_Database::table('fin_spaces');
		foreach (Lemomiz_FD_Personnel::all() as $p) {
			if (!empty($p['space_id'])) {
				$linked[(int) $p['space_id']] = true;
				$wpdb->update($ts, ['name' => $p['full_name']], ['id' => (int) $p['space_id']]);
			}
		}
		$now = current_time('mysql');
		foreach (Lemomiz_FD_Finspace::spaces() as $sp) {
			if ('business' === $sp['space_type'] || isset($linked[(int) $sp['id']])) {
				continue;
			}
			$name = trim(preg_replace('/^(فضای شخصی|حساب شخصی)\s*/u', '', (string) $sp['name']));
			$wpdb->insert(Lemomiz_FD_Database::table('personnel'), [
				'full_name' => '' !== $name ? $name : (string) $sp['name'],
				'role' => '',
				'monthly_salary' => 0,
				'space_id' => (int) $sp['id'],
				'is_active' => (int) $sp['is_active'],
				'note' => (string) $sp['note'],
				'created_at' => $now,
				'updated_at' => $now
			]);
		}
		Lemomiz_FD_Personnel::flush();
		update_option('lemomiz_fd_migrated_1120', 1);
	}
	public static function run_1110() {
		if (get_option('lemomiz_fd_migrated_1110')) {
			return;
		}
		global $wpdb;
		Lemomiz_FD_Personnel::flush();
		$pt = Lemomiz_FD_Database::table('personnel');
		foreach (Lemomiz_FD_Personnel::all() as $p) {
			if (!empty($p['space_id'])) {
				continue;
			}
			$sid = Lemomiz_FD_Finspace::create_personal_space($p['full_name']);
			if ($sid) {
				$wpdb->update($pt, ['space_id' => $sid], ['id' => (int) $p['id']]);
			}
		}
		Lemomiz_FD_Personnel::flush();
		update_option('lemomiz_fd_migrated_1110', 1);
	}
	public static function run_180() {
		if (get_option('lemomiz_fd_migrated_180')) {
			return;
		}
		global $wpdb;
		$ex = Lemomiz_FD_Database::table('expenses');
		$wpdb->query(
			"UPDATE {$ex} SET description = paid_to WHERE ( description IS NULL OR description = '' ) AND paid_to IS NOT NULL AND paid_to <> ''"
		);
		if ('' === (string) Lemomiz_FD_Settings::get('expense_categories', '')) {
			Lemomiz_FD_Settings::set(
				'expense_categories',
				wp_json_encode(Lemomiz_FD_Calculator::default_category_rows(), JSON_UNESCAPED_UNICODE)
			);
		}
		Lemomiz_FD_Finspace::seed_defaults();
		$ts = Lemomiz_FD_Database::table('fin_spaces');
		$biz = (array) $wpdb->get_col("SELECT id FROM {$ts} WHERE space_type = 'business' ORDER BY id ASC");
		if (empty($biz)) {
			$wpdb->insert($ts, [
				'name' => 'کسب‌وکار',
				'space_type' => 'business',
				'sort_order' => 0,
				'is_active' => 1,
				'created_at' => current_time('mysql'),
				'updated_at' => current_time('mysql')
			]);
		} else {
			array_shift($biz);
			foreach ($biz as $extra) {
				$wpdb->update($ts, ['space_type' => 'shared'], ['id' => (int) $extra]);
			}
		}
		if (class_exists('Lemomiz_FD_Calculator')) {
			Lemomiz_FD_Calculator::reset_category_cache();
			Lemomiz_FD_Calculator::flush_all_cache();
		}
		update_option('lemomiz_fd_migrated_180', 1);
	}
	public static function run_190() {
		if (get_option('lemomiz_fd_migrated_190')) {
			return;
		}
		global $wpdb;
		$rv = Lemomiz_FD_Database::table('payment_receivables');
		$wpdb->query(
			"UPDATE {$rv} r INNER JOIN {$wpdb->posts} p ON p.ID = r.order_id SET r.order_date = DATE(p.post_date) WHERE r.order_date IS NULL"
		);
		$hpos = $wpdb->prefix . 'wc_orders';
		if ($hpos === $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $hpos))) {
			$wpdb->query(
				"UPDATE {$rv} r INNER JOIN {$hpos} o ON o.id = r.order_id SET r.order_date = DATE(o.date_created_gmt) WHERE r.order_date IS NULL"
			);
		}
		Lemomiz_FD_Personnel::flush();
		$pt = Lemomiz_FD_Database::table('personnel');
		foreach (Lemomiz_FD_Personnel::all() as $p) {
			$role = (string) $p['role'];
			if (!empty($p['space_id']) || (false === strpos($role, 'موسس') && false === strpos($role, 'مؤسس'))) {
				continue;
			}
			$sid = Lemomiz_FD_Finspace::create_personal_space($p['full_name']);
			if ($sid) {
				$wpdb->update($pt, ['space_id' => $sid], ['id' => (int) $p['id']]);
			}
		}
		Lemomiz_FD_Personnel::flush();
		if (class_exists('Lemomiz_FD_Calculator')) {
			Lemomiz_FD_Calculator::flush_all_cache();
		}
		update_option('lemomiz_fd_migrated_190', 1);
	}
	public static function run_170() {
		if (get_option(self::OPTION)) {
			return;
		}
		global $wpdb;
		$now = current_time('mysql');
		Lemomiz_FD_Finspace::seed_defaults();
		if ('' === (string) Lemomiz_FD_Settings::get('personnel_roles', '')) {
			Lemomiz_FD_Settings::set(
				'personnel_roles',
				wp_json_encode(Lemomiz_FD_Personnel::default_roles(), JSON_UNESCAPED_UNICODE)
			);
		}
		$labels = ['pouria' => 'پوریا', 'pedram' => 'پدرام'];
		$ptx = Lemomiz_FD_Database::table('partner_transactions');
		$ms = Lemomiz_FD_Database::table('monthly_settings');
		$pers = Lemomiz_FD_Database::table('personnel');
		$ex = Lemomiz_FD_Database::table('expenses');
		$has_people = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$pers}") > 0;
		$ids = [];
		if (!$has_people) {
			foreach ($labels as $key => $name) {
				$sal = (float) Lemomiz_FD_Settings::get('salary_' . $key, 0);
				$any_ms = (float) $wpdb->get_var("SELECT COALESCE(MAX(salary_{$key}),0) FROM {$ms}");
				$any_tx = (int) $wpdb->get_var(
					$wpdb->prepare("SELECT COUNT(*) FROM {$ptx} WHERE partner_key = %s", $key)
				);
				if ($sal <= 0 && $any_ms <= 0 && $any_tx <= 0) {
					continue;
				}
				$wpdb->insert($pers, [
					'full_name' => $name,
					'role' => 'موسس',
					'monthly_salary' => $sal,
					'is_active' => 1,
					'note' => 'منتقل‌شده از حساب شرکا',
					'created_at' => $now,
					'updated_at' => $now
				]);
				$ids[$key] = (int) $wpdb->insert_id;
			}
			if (!empty($ids)) {
				$rows = $wpdb->get_results("SELECT id, salary_pouria, salary_pedram FROM {$ms}", ARRAY_A);
				foreach ((array) $rows as $r) {
					$sj = [];
					foreach ($ids as $key => $pid) {
						$sj[(string) $pid] = (float) $r['salary_' . $key];
					}
					$wpdb->update($ms, ['salaries_json' => wp_json_encode($sj)], ['id' => (int) $r['id']]);
				}
			}
		}
		$type_labels = [
			'withdrawal' => 'برداشت شخصی شریک',
			'withdrawal_shared' => 'برداشت مشترک شرکا',
			'salary_payment' => 'پرداخت حقوق شریک'
		];
		$txs = $wpdb->get_results(
			"SELECT * FROM {$ptx} WHERE source_type NOT IN ('expense','loan') ORDER BY id ASC",
			ARRAY_A
		);
		foreach ((array) $txs as $tx) {
			$ref = 'ptx:' . (int) $tx['id'];
			if ($wpdb->get_var($wpdb->prepare("SELECT id FROM {$ex} WHERE source_ref = %s", $ref))) {
				continue;
			}
			$pname = $labels[$tx['partner_key']] ?? $tx['partner_key'];
			$tl = $type_labels[$tx['transaction_type']] ?? $tx['transaction_type'];
			$wpdb->insert($ex, [
				'expense_date' => $tx['transaction_date'],
				'category' => 'partner_legacy',
				'description' => $tl,
				'amount' => (float) $tx['amount'],
				'payer' => substr((string) $tx['partner_key'], 0, 20),
				'payment_source' => 'partner',
				'paid_to' => $pname,
				'source_ref' => $ref,
				'note' => trim($tl . '، از جیب شریک (' . $pname . ')، منتقل‌شده از حساب شرکا. ' . (string) $tx['note']),
				'created_at' => $now,
				'updated_at' => $now
			]);
		}
		update_option(self::OPTION, $now);
		if (class_exists('Lemomiz_FD_Calculator')) {
			Lemomiz_FD_Calculator::flush_all_cache();
		}
	}
}
