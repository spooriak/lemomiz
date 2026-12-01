<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Gateway {
	const CACHE_GROUP = 'lemomiz_fd_gw';
	public static function models($only_active = false) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_models');
		$sql = "SELECT * FROM {$t}";
		if ($only_active) {
			$sql .= ' WHERE is_active = 1';
		}
		$sql .= ' ORDER BY id ASC';
		return (array) $wpdb->get_results($sql, ARRAY_A);
	}
	public static function get_model($id) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_models');
		return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t} WHERE id = %d", $id), ARRAY_A);
	}
	public static function seed_default_models() {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_models');
		$count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t}");
		if ($count > 0) {
			return;
		}
		$now = current_time('mysql');
		$defaults = [
			[
				'name' => 'اسنپ‌پی ۴ قسطه',
				'match_keywords' => "snappay\nsnapp pay\nاسنپ پی\nاسنپ‌پی\nاسنپ",
				'fee_percent' => 11
			],
			[
				'name' => 'ترب‌پی ۴ قسطه',
				'match_keywords' => "torob\ntorobpay\ntorob pay\nترب پی\nترب‌پی\nپرداخت اقساطی ترب‌پی\nترب",
				'fee_percent' => 6
			],
			[
				'name' => 'باسلام ۴ قسطه',
				'match_keywords' => "basalam\nbaslam\nباسلام\nبا سلام\nبسلم",
				'fee_percent' => 12
			]
		];
		foreach ($defaults as $d) {
			$wpdb->insert(
				$t,
				[
					'name' => $d['name'],
					'match_keywords' => $d['match_keywords'],
					'payment_type' => 'installment',
					'installment_count' => 4,
					'fee_percent' => $d['fee_percent'],
					'split_type' => 'equal',
					'custom_splits_json' => '',
					'interval_type' => 'monthly',
					'interval_days' => 30,
					'settlement_day' => 1,
					'start_type' => 'next_month',
					'start_after_days' => 0,
					'is_active' => 1,
					'created_at' => $now,
					'updated_at' => $now
				],
				['%s', '%s', '%s', '%d', '%f', '%s', '%s', '%s', '%d', '%d', '%s', '%d', '%d', '%s', '%s']
			);
		}
	}
	public static function match_model_for($payment_title, $payment_method = '', $models = null, $order_gdate = '') {
		if (self::is_card_to_card($payment_title, $payment_method)) {
			return null;
		}
		if (null === $models) {
			$models = self::models(true);
		}
		$hay = self::normalize($payment_title . ' ' . $payment_method);
		if ('' === trim($hay)) {
			return null;
		}
		$order_gdate = $order_gdate ? substr($order_gdate, 0, 10) : '';
		$best = null;
		foreach ($models as $m) {
			$matched = false;
			$gid = isset($m['gateway_id']) ? trim((string) $m['gateway_id']) : '';
			if ('' !== $gid && trim((string) $payment_method) === $gid) {
				$matched = true;
			}
			$kw = $matched ? [] : preg_split('/[\r\n,]+/', (string) $m['match_keywords']);
			foreach ($kw as $k) {
				$k = self::normalize($k);
				if ('' === $k) {
					continue;
				}
				if (false !== mb_strpos($hay, $k)) {
					$matched = true;
					break;
				}
			}
			if (!$matched) {
				continue;
			}
			if ($order_gdate && !self::date_in_model_range($m, $order_gdate)) {
				continue;
			}
			if (null === $best) {
				$best = $m;
			} else {
				$bs = isset($best['date_start']) ? (string) $best['date_start'] : '';
				$ms = isset($m['date_start']) ? (string) $m['date_start'] : '';
				if ($ms > $bs) {
					$best = $m;
				}
			}
		}
		return $best;
	}
	public static function date_in_model_range($model, $order_gdate) {
		$ds = isset($model['date_start']) ? (string) $model['date_start'] : '';
		$de = isset($model['date_end']) ? (string) $model['date_end'] : '';
		if ($ds && '0000-00-00' !== $ds && $order_gdate < $ds) {
			return false;
		}
		if ($de && '0000-00-00' !== $de && $order_gdate > $de) {
			return false;
		}
		return true;
	}
	public static function find_overlapping_models(
		$model_id,
		$keywords,
		$payment_type,
		$date_start,
		$date_end,
		$is_active
	) {
		if ('installment' !== $payment_type || !$is_active) {
			return [];
		}
		$my_kw = [];
		foreach (preg_split('/[\r\n,]+/', (string) $keywords) as $k) {
			$k = self::normalize($k);
			if ('' !== $k) {
				$my_kw[] = $k;
			}
		}
		if (empty($my_kw)) {
			return [];
		}
		$ds = $date_start ? substr($date_start, 0, 10) : '0000-00-00';
		$de = $date_end ? substr($date_end, 0, 10) : '9999-12-31';
		$out = [];
		foreach (self::models(true) as $m) {
			if ((int) $m['id'] === (int) $model_id) {
				continue;
			}
			if ('installment' !== $m['payment_type']) {
				continue;
			}
			$shared = false;
			foreach (
				preg_split(
					'/[\r\n,]+/',
					(string) $m['match_keywords'] . "\n" . (isset($m['gateway_id']) ? (string) $m['gateway_id'] : '')
				)
				as $k
			) {
				$k = self::normalize($k);
				if ('' === $k) {
					continue;
				}
				foreach ($my_kw as $mk) {
					if ($k === $mk || false !== mb_strpos($k, $mk) || false !== mb_strpos($mk, $k)) {
						$shared = true;
						break 2;
					}
				}
			}
			if (!$shared) {
				continue;
			}
			$ods =
				!empty($m['date_start']) && '0000-00-00' !== $m['date_start']
					? substr($m['date_start'], 0, 10)
					: '0000-00-00';
			$ode =
				!empty($m['date_end']) && '0000-00-00' !== $m['date_end']
					? substr($m['date_end'], 0, 10)
					: '9999-12-31';
			if ($ds <= $ode && $ods <= $de) {
				$out[] = $m['name'];
			}
		}
		return $out;
	}
	public static function is_card_to_card($payment_title, $payment_method = '') {
		$m = strtolower(trim((string) $payment_method));
		if (in_array($m, ['bacs', 'cheque', 'cardtocard', 'card2card', 'card_to_card', 'card-to-card', 'c2c'], true)) {
			return true;
		}
		$h = self::normalize($payment_title . ' ' . $payment_method);
		foreach (
			[
				'کارتبهکارت',
				'کارت‌به‌کارت',
				'cardtocard',
				'card2card',
				'card_to_card',
				'card-to-card',
				'واریزبانکی',
				'انتقالبانکی'
			]
			as $k
		) {
			if (false !== mb_strpos($h, self::normalize($k))) {
				return true;
			}
		}
		return false;
	}
	public static function card_to_card_orders($jy, $jm) {
		global $wpdb;
		$sales = Lemomiz_FD_WooCommerce_Reader::get_month_sales($jy, $jm);
		$out = [];
		foreach ($sales['orders'] as $o) {
			if (self::is_card_to_card($o['payment_title'], $o['payment_method'])) {
				$out[(int) $o['id']] = ['order' => $o, 'rec' => null];
			}
		}
		if ($out) {
			$t = Lemomiz_FD_Database::table('payment_receivables');
			$rows = (array) $wpdb->get_results(
				'SELECT * FROM ' .
					$t .
					' WHERE ( payment_model_id = 0 OR payment_model_id IS NULL ) AND order_id IN (' .
					implode(',', array_map('intval', array_keys($out))) .
					')',
				ARRAY_A
			);
			foreach ($rows as $r) {
				if (isset($out[(int) $r['order_id']])) {
					$out[(int) $r['order_id']]['rec'] = $r;
				}
			}
		}
		return $out;
	}
	public static function save_card_to_card($order, $account_id, $gdate, $actual = null, $fee = 0.0, $note = '') {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$oid = (int) $order['id'];
		$ref = 'c2c:' . $oid;
		if ($account_id <= 0) {
			$wpdb->delete($t, ['order_id' => $oid, 'payment_model_id' => 0]);
			self::c2c_fee_expense($ref, 0, '', 0, $order);
			return true;
		}
		$odate = substr((string) $order['date'], 0, 10);
		$total = (float) $order['total'];
		$fee = max(0.0, round((float) $fee, 2));
		$net = round($total - $fee, 2);
		$actual = null === $actual || '' === $actual ? $net : round((float) $actual, 2);
		$pdate = $gdate ? $gdate : $odate;
		$row = [
			'order_id' => $oid,
			'order_number' => $order['number'],
			'payment_model_id' => 0,
			'gateway_name' => 'کارت به کارت',
			'installment_number' => 1,
			'total_installments' => 1,
			'order_total' => $total,
			'order_date' => $odate,
			'gross_installment_amount' => $total,
			'fee_percent' => $total > 0 ? round(($fee / $total) * 100, 3) : 0,
			'fee_amount' => $fee,
			'net_expected_amount' => $net,
			'due_date' => $odate,
			'paid_status' => $actual + 0.01 < $net ? 'partial' : 'paid',
			'actual_paid_amount' => $actual,
			'actual_paid_date' => $pdate,
			'difference_amount' => round($actual - $net, 2),
			'account_id' => (int) $account_id,
			'note' => (string) $note,
			'updated_at' => current_time('mysql')
		];
		$id = (int) $wpdb->get_var(
			$wpdb->prepare("SELECT id FROM {$t} WHERE order_id = %d AND installment_number = 1", $oid)
		);
		if ($id) {
			$wpdb->update($t, $row, ['id' => $id]);
		} else {
			$row['created_at'] = current_time('mysql');
			$wpdb->insert($t, $row);
		}
		self::c2c_fee_expense($ref, $fee, $pdate, (int) $account_id, $order);
		return true;
	}
	private static function c2c_fee_expense($ref, $fee, $date, $account_id, $order) {
		global $wpdb;
		$ex = Lemomiz_FD_Database::table('expenses');
		$eid = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$ex} WHERE source_ref = %s", $ref));
		if ($fee <= 0) {
			if ($eid) {
				$wpdb->delete($ex, ['id' => $eid]);
			}
			return;
		}
		$data = [
			'expense_date' => $date,
			'category' => 'transaction_fee',
			'description' => 'کارمزد کارت به کارت، سفارش #' . $order['number'],
			'amount' => $fee,
			'payer' => 'business',
			'payment_source' => 'business',
			'paid_to' => 'کارت به کارت',
			'account_id' => $account_id ? $account_id : null,
			'source_ref' => $ref,
			'is_realized' => 1,
			'note' => 'ثبت خودکار از تسویه‌ی کارت به کارت',
			'updated_at' => current_time('mysql')
		];
		if ($eid) {
			$wpdb->update($ex, $data, ['id' => $eid]);
		} else {
			$data['created_by'] = get_current_user_id();
			$data['created_at'] = current_time('mysql');
			$wpdb->insert($ex, $data);
		}
	}
	public static function apply_settled_month($jy, $jm) {
		global $wpdb;
		$recv = Lemomiz_FD_Database::table('payment_receivables');
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$start = substr($range['start'], 0, 10);
		$end = substr($range['end'], 0, 10);
		foreach (self::settlements_for_month($jy, $jm) as $mid => $st) {
			if ('settled' !== $st['settlement_status']) {
				continue;
			}
			$pd = !empty($st['actual_received_date']) ? $st['actual_received_date'] : $end;
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$recv} SET settlement_id = %d, paid_status = 'paid', actual_paid_amount = net_expected_amount, actual_paid_date = %s, difference_amount = 0 WHERE due_date BETWEEN %s AND %s AND payment_model_id = %d AND paid_status IN ('unpaid','overdue')",
					(int) $st['id'],
					$pd,
					$start,
					$end,
					(int) $mid
				)
			);
		}
	}
	private static function normalize($s) {
		$s = mb_strtolower(trim((string) $s));
		return str_replace(["\xE2\x80\x8C", ' '], '', $s);
	}
	public static function compute_schedule($model, $order_total) {
		$order_total = (float) $order_total;
		$count = max(1, (int) $model['installment_count']);
		$fee_pct = (float) $model['fee_percent'];
		$splits = [];
		if ('custom' === $model['split_type'] && !empty($model['custom_splits_json'])) {
			$arr = json_decode($model['custom_splits_json'], true);
			if (is_array($arr) && count($arr) === $count) {
				$sum = array_sum($arr);
				if ($sum > 0) {
					foreach ($arr as $p) {
						$splits[] = (float) $p / $sum;
					}
				}
			}
		}
		if (empty($splits)) {
			for ($i = 0; $i < $count; $i++) {
				$splits[] = 1 / $count;
			}
		}
		$rows = [];
		$acc_gross = 0;
		$acc_net = 0;
		for ($i = 0; $i < $count; $i++) {
			$is_last = $i === $count - 1;
			if ($is_last) {
				$gross = round($order_total - $acc_gross, 2);
			} else {
				$gross = round($order_total * $splits[$i], 2);
			}
			$fee = round(($gross * $fee_pct) / 100, 2);
			$net = round($gross - $fee, 2);
			$acc_gross += $gross;
			$acc_net += $net;
			$rows[] = ['installment_number' => $i + 1, 'gross' => $gross, 'fee' => $fee, 'net' => $net];
		}
		return $rows;
	}
	public static function due_date_for($model, $order_gdate, $index) {
		$start_type = $model['start_type'];
		$interval = $model['interval_type'];
		$set_day = max(1, (int) $model['settlement_day']);
		if ('days' === $interval) {
			$base_days = 'after_days' === $start_type ? (int) $model['start_after_days'] : 0;
			$offset = $base_days + $index * max(1, (int) $model['interval_days']);
			$ts = strtotime($order_gdate . ' +' . $offset . ' days');
			return gmdate('Y-m-d', $ts);
		}
		[$ojy, $ojm] = Lemomiz_FD_Jalali::gregorian_to_jalali(
			substr($order_gdate, 0, 4),
			substr($order_gdate, 5, 2),
			substr($order_gdate, 8, 2)
		);
		$ojy = (int) $ojy;
		$ojm = (int) $ojm;
		$start_offset = 1;
		if ('same_month' === $start_type) {
			$start_offset = 0;
		} elseif ('after_days' === $start_type) {
			$ts = strtotime($order_gdate . ' +' . ((int) $model['start_after_days']) . ' days');
			[$ojy, $ojm] = Lemomiz_FD_Jalali::gregorian_to_jalali(gmdate('Y', $ts), gmdate('m', $ts), gmdate('d', $ts));
			$ojy = (int) $ojy;
			$ojm = (int) $ojm;
			$start_offset = 0;
		}
		$total_m = $ojm - 1 + $start_offset + $index;
		$tjy = $ojy + intdiv($total_m, 12);
		$tjm = ($total_m % 12) + 1;
		$max_day = $tjm <= 6 ? 31 : ($tjm <= 11 ? 30 : 29);
		$day = min($set_day, $max_day);
		[$gy, $gm, $gd] = Lemomiz_FD_Jalali::jalali_to_gregorian($tjy, $tjm, $day);
		return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
	}
	public static function build_for_order($order, $model_id = 0, $rebuild = false) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$order_id = (int) $order['id'];
		if ($order_id <= 0) {
			return ['status' => 'skip', 'reason' => 'no_id'];
		}
		$order_gdate = substr($order['date'], 0, 10);
		$model = $model_id
			? self::get_model($model_id)
			: self::match_model_for($order['payment_title'], $order['payment_method'], null, $order_gdate);
		if (!$model) {
			return ['status' => 'unmatched'];
		}
		$existing = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t} WHERE order_id = %d", $order_id));
		if ($existing > 0 && !$rebuild) {
			return ['status' => 'exists'];
		}
		$order_total = (float) $order['total'];
		$gateway = $model['name'];
		if ('cash' === $model['payment_type']) {
			$fee = round(($order_total * (float) $model['fee_percent']) / 100, 2);
			$net = round($order_total - $fee, 2);
			$row = [
				'order_id' => $order_id,
				'order_number' => $order['number'],
				'payment_model_id' => (int) $model['id'],
				'gateway_name' => $gateway,
				'installment_number' => 1,
				'total_installments' => 1,
				'order_total' => $order_total,
				'order_date' => substr((string) $order_gdate, 0, 10),
				'gross_installment_amount' => $order_total,
				'fee_percent' => (float) $model['fee_percent'],
				'fee_amount' => $fee,
				'net_expected_amount' => $net,
				'due_date' => $order_gdate,
				'paid_status' => 'unpaid',
				'difference_amount' => 0,
				'created_at' => current_time('mysql'),
				'updated_at' => current_time('mysql')
			];
			self::upsert_receivable($row, $rebuild);
			return ['status' => 'built', 'installments' => 1, 'cash' => true];
		}
		$schedule = self::compute_schedule($model, $order_total);
		$count = count($schedule);
		$built = 0;
		foreach ($schedule as $idx => $s) {
			$inst_no = $s['installment_number'];
			$cur = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, paid_status, actual_paid_amount, settlement_id FROM {$t} WHERE order_id = %d AND installment_number = %d",
					$order_id,
					$inst_no
				),
				ARRAY_A
			);
			if (
				$cur &&
				('paid' === $cur['paid_status'] || null !== $cur['actual_paid_amount'] || !empty($cur['settlement_id']))
			) {
				continue;
			}
			$due = self::due_date_for($model, $order_gdate, $idx);
			$row = [
				'order_id' => $order_id,
				'order_number' => $order['number'],
				'payment_model_id' => (int) $model['id'],
				'gateway_name' => $gateway,
				'installment_number' => $inst_no,
				'total_installments' => $count,
				'order_total' => $order_total,
				'order_date' => substr((string) $order_gdate, 0, 10),
				'gross_installment_amount' => $s['gross'],
				'fee_percent' => (float) $model['fee_percent'],
				'fee_amount' => $s['fee'],
				'net_expected_amount' => $s['net'],
				'due_date' => $due,
				'paid_status' => 'unpaid',
				'difference_amount' => 0,
				'created_at' => current_time('mysql'),
				'updated_at' => current_time('mysql')
			];
			self::upsert_receivable($row, true);
			$built++;
		}
		return ['status' => 'built', 'installments' => $built];
	}
	private static function upsert_receivable($row, $overwrite) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$t} WHERE order_id = %d AND installment_number = %d",
				$row['order_id'],
				$row['installment_number']
			)
		);
		if ($id) {
			if (!$overwrite) {
				return;
			}
			unset($row['created_at']);
			$wpdb->update($t, $row, ['id' => $id]);
		} else {
			$wpdb->insert($t, $row);
		}
	}
	public static function rebuild_future_for_model($model_id) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$order_ids = $wpdb->get_col(
			$wpdb->prepare("SELECT DISTINCT order_id FROM {$t} WHERE payment_model_id = %d", $model_id)
		);
		$done = 0;
		foreach ((array) $order_ids as $oid) {
			$order = Lemomiz_FD_WooCommerce_Reader::get_order_basic((int) $oid);
			if (!$order) {
				continue;
			}
			self::build_for_order($order, $model_id, true);
			$done++;
		}
		return $done;
	}
	public static function record_payment($id, $amount, $gdate, $note = '', $account_id = null) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$rec = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t} WHERE id = %d", $id), ARRAY_A);
		if (!$rec) {
			return false;
		}
		$expected = (float) $rec['net_expected_amount'];
		$amount = (float) $amount;
		$diff = round($amount - $expected, 2);
		if ($amount <= 0) {
			$status = 'unpaid';
			$diff = 0;
		} elseif (abs($diff) < 0.01) {
			$status = 'paid';
		} elseif ($amount < $expected) {
			$status = 'partial';
		} else {
			$status = 'paid';
		}
		$wpdb->update(
			$t,
			[
				'actual_paid_amount' => $amount > 0 ? $amount : null,
				'actual_paid_date' => $amount > 0 ? $gdate : null,
				'difference_amount' => $diff,
				'paid_status' => $status,
				'note' => $note,
				'updated_at' => current_time('mysql')
			],
			['id' => $id]
		);
		if (null !== $account_id) {
			self::set_receivable_account($id, $account_id);
		}
		return true;
	}
	public static function set_receivable_account($id, $account_id) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$t} SET account_id = NULLIF(%d, 0), updated_at = %s WHERE id = %d AND payment_model_id > 0",
				(int) $account_id,
				current_time('mysql'),
				(int) $id
			)
		);
	}
	public static function settlement_account($settlement, $model) {
		if ($settlement && !empty($settlement['account_id'])) {
			return (int) $settlement['account_id'];
		}
		return $model && !empty($model['account_id']) ? (int) $model['account_id'] : 0;
	}
	public static function pin_past_account($model_id, $old_account) {
		global $wpdb;
		$old_account = (int) $old_account;
		if ($old_account <= 0) {
			return;
		}
		$st = Lemomiz_FD_Database::table('gateway_monthly_settlements');
		$rv = Lemomiz_FD_Database::table('payment_receivables');
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$st} SET account_id = %d WHERE payment_model_id = %d AND ( account_id IS NULL OR account_id = 0 )",
				$old_account,
				(int) $model_id
			)
		);
		$model = self::get_model($model_id);
		if ($model && 'cash' === $model['payment_type']) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$rv} SET account_id = %d WHERE payment_model_id = %d AND ( account_id IS NULL OR account_id = 0 ) AND due_date <= %s",
					$old_account,
					(int) $model_id,
					current_time('Y-m-d')
				)
			);
		}
	}
	public static function settlement_splits($settlements) {
		global $wpdb;
		$out = [];
		if (empty($settlements)) {
			return $out;
		}
		$rv = Lemomiz_FD_Database::table('payment_receivables');
		$ids = implode(',', array_map('intval', array_keys($settlements)));
		$rows = (array) $wpdb->get_results(
			"SELECT settlement_id AS sid, account_id AS acc, COUNT(*) AS n, MAX(COALESCE(actual_paid_date, due_date)) AS d, SUM(COALESCE(actual_paid_amount, net_expected_amount)) AS amt FROM {$rv} WHERE settlement_id IN ({$ids}) AND payment_model_id > 0 AND account_id > 0 AND paid_status <> 'cancelled' GROUP BY settlement_id, account_id ORDER BY settlement_id, account_id",
			ARRAY_A
		);
		foreach ($rows as $r) {
			$sid = (int) $r['sid'];
			if ((int) $r['acc'] === (int) $settlements[$sid]) {
				continue;
			}
			$out[$sid][] = [
				'acc' => (int) $r['acc'],
				'amount' => round((float) $r['amt'], 2),
				'date' => (string) $r['d'],
				'count' => (int) $r['n']
			];
		}
		return $out;
	}
	public static function clear_payment($id) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$wpdb->update(
			$t,
			[
				'actual_paid_amount' => null,
				'actual_paid_date' => null,
				'difference_amount' => 0,
				'paid_status' => 'unpaid',
				'updated_at' => current_time('mysql')
			],
			['id' => $id]
		);
		return true;
	}
	public static function month_cash($jy, $jm) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$start = substr($range['start'], 0, 10);
		$end = substr($range['end'], 0, 10);
		$sales = Lemomiz_FD_WooCommerce_Reader::get_month_sales($jy, $jm);
		$registered = (float) $sales['total_revenue'];
		$models = self::models();
		$mtype = [];
		foreach ($models as $mm) {
			$mtype[(int) $mm['id']] = $mm['payment_type'];
		}
		$installment_sales = 0.0;
		$cash_sales = 0.0;
		$plain_cash = 0.0;
		$matched = [];
		foreach ($sales['orders'] as $o) {
			$m = self::match_model_for(
				$o['payment_title'],
				$o['payment_method'],
				$models,
				isset($o['date']) ? $o['date'] : ''
			);
			if ($m) {
				$matched[(int) $o['id']] = $o;
			}
			if ($m && 'installment' === $m['payment_type']) {
				$installment_sales += (float) $o['total'];
			} else {
				$cash_sales += (float) $o['total'];
				if (!$m) {
					$plain_cash += (float) $o['total'];
				}
			}
		}
		self::ensure_built($matched);
		$rows_due = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT payment_model_id, COALESCE(SUM(net_expected_amount),0) AS s FROM {$t} WHERE due_date BETWEEN %s AND %s AND payment_model_id > 0 GROUP BY payment_model_id",
				$start,
				$end
			),
			ARRAY_A
		);
		$settlements = self::settlements_for_month($jy, $jm);
		$inst_due = 0.0;
		$contrib = 0.0;
		$settled_actual = 0.0;
		$settled_extra = 0.0;
		$settled_net_expected = 0.0;
		$seen = [];
		foreach ((array) $rows_due as $rd) {
			$mid = (int) $rd['payment_model_id'];
			$seen[$mid] = true;
			if (isset($mtype[$mid]) && 'installment' === $mtype[$mid]) {
				$inst_due += (float) $rd['s'];
			}
			$st = isset($settlements[$mid]) ? $settlements[$mid] : null;
			if ($st && null !== $st['actual_received_amount']) {
				$contrib += (float) $st['actual_received_amount'] + (float) $st['extra_transaction_fee'];
				$settled_actual += (float) $st['actual_received_amount'];
				$settled_extra += (float) $st['extra_transaction_fee'];
				$settled_net_expected += (float) $st['expected_net_amount'];
			} else {
				$contrib += (float) $rd['s'];
			}
		}
		foreach ($settlements as $mid => $st) {
			if (isset($seen[$mid]) || null === $st['actual_received_amount']) {
				continue;
			}
			$contrib += (float) $st['actual_received_amount'] + (float) $st['extra_transaction_fee'];
			$settled_actual += (float) $st['actual_received_amount'];
			$settled_extra += (float) $st['extra_transaction_fee'];
		}
		$actual = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(actual_paid_amount),0) FROM {$t} WHERE actual_paid_date BETWEEN %s AND %s AND settlement_id IS NULL",
				$start,
				$end
			)
		);
		return [
			'registered_sales' => $registered,
			'cash_sales' => $cash_sales,
			'installment_sales' => $installment_sales,
			'installment_due' => $inst_due,
			'actual_received' => $actual + $settled_actual,
			'cash_receipt' => $plain_cash + $contrib,
			'settled_actual' => $settled_actual,
			'settled_extra_fee' => $settled_extra,
			'settled_net_expected' => $settled_net_expected
		];
	}
	public static function ensure_built($orders) {
		if (empty($orders)) {
			return 0;
		}
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$ids = implode(',', array_map('intval', array_keys($orders)));
		$have = array_flip(
			array_map('intval', (array) $wpdb->get_col("SELECT DISTINCT order_id FROM {$t} WHERE order_id IN ({$ids})"))
		);
		$built = 0;
		foreach ($orders as $oid => $o) {
			if (!isset($have[(int) $oid])) {
				$res = self::build_for_order($o, 0, false);
				if (isset($res['status']) && 'built' === $res['status']) {
					$built++;
				}
			}
		}
		return $built;
	}
	public static function ensure_month_built($jy, $jm) {
		$sales = Lemomiz_FD_WooCommerce_Reader::get_month_sales($jy, $jm);
		$models = self::models(true);
		$matched = [];
		foreach ($sales['orders'] as $o) {
			if (
				self::match_model_for(
					$o['payment_title'],
					$o['payment_method'],
					$models,
					isset($o['date']) ? $o['date'] : ''
				)
			) {
				$matched[(int) $o['id']] = $o;
			}
		}
		$n = self::ensure_built($matched);
		self::apply_settled_month($jy, $jm);
		return $n;
	}
	public static function build_range_for_model($model_id) {
		$m = self::get_model($model_id);
		if (!$m) {
			return 0;
		}
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		$sy = (int) $cy;
		$sm = (int) $cm;
		if (!empty($m['date_start']) && '0000-00-00' !== $m['date_start']) {
			$g = explode('-', substr($m['date_start'], 0, 10));
			$j = Lemomiz_FD_Jalali::gregorian_to_jalali((int) $g[0], (int) $g[1], (int) $g[2]);
			$sy = (int) $j[0];
			$sm = (int) $j[1];
		} else {
			$sm -= 11;
			while ($sm < 1) {
				$sm += 12;
				$sy--;
			}
		}
		$built = 0;
		for ($i = 0; $i < 24; $i++) {
			if ($sy * 12 + $sm > (int) $cy * 12 + (int) $cm) {
				break;
			}
			$built += self::ensure_month_built($sy, $sm);
			$sm++;
			if ($sm > 12) {
				$sm = 1;
				$sy++;
			}
		}
		return $built;
	}
	public static function on_order_event($order_id) {
		if (is_object($order_id) && method_exists($order_id, 'get_id')) {
			$order_id = $order_id->get_id();
		}
		if (!function_exists('wc_get_order')) {
			return;
		}
		$o = wc_get_order((int) $order_id);
		if (!$o || !is_a($o, 'WC_Order')) {
			return;
		}
		$valid = array_filter(
			array_map('trim', explode(',', (string) Lemomiz_FD_Settings::get('valid_order_statuses', '')))
		);
		if (!empty($valid) && !in_array($o->get_status(), $valid, true)) {
			return;
		}
		$d = $o->get_date_created();
		self::build_for_order(
			[
				'id' => $o->get_id(),
				'number' => $o->get_order_number(),
				'date' => $d ? $d->date('Y-m-d') : current_time('Y-m-d'),
				'total' => (float) $o->get_total(),
				'payment_title' => (string) $o->get_payment_method_title(),
				'payment_method' => (string) $o->get_payment_method()
			],
			0,
			false
		);
		if (class_exists('Lemomiz_FD_Calculator')) {
			Lemomiz_FD_Calculator::flush_all_cache();
		}
	}
	public static function site_gateways() {
		static $memo = null;
		if (null !== $memo) {
			return $memo;
		}
		$out = [];
		if (function_exists('WC') && WC() && method_exists(WC(), 'payment_gateways') && WC()->payment_gateways()) {
			foreach ((array) WC()->payment_gateways()->payment_gateways() as $gid => $g) {
				$title = method_exists($g, 'get_title') ? wp_strip_all_tags((string) $g->get_title()) : (string) $gid;
				$mt = isset($g->method_title) ? wp_strip_all_tags((string) $g->method_title) : '';
				$label = '' !== trim($title) ? $title : $gid;
				if ($mt && $mt !== $label) {
					$label .= ' (' . $mt . ')';
				}
				$enabled = isset($g->enabled) && 'yes' === $g->enabled;
				$out[$gid] = $label . ($enabled ? '' : '، غیرفعال');
			}
		}
		if (method_exists('Lemomiz_FD_WooCommerce_Reader', 'get_orders_page')) {
			foreach ((array) Lemomiz_FD_WooCommerce_Reader::get_orders_page(1, 100) as $o) {
				$pm = isset($o['payment_method']) ? (string) $o['payment_method'] : '';
				if ('' !== $pm && !isset($out[$pm])) {
					$out[$pm] =
						(!empty($o['payment_title']) ? wp_strip_all_tags($o['payment_title']) : $pm) . '، از سفارش‌ها';
				}
			}
		}
		foreach (self::models() as $m) {
			if (!empty($m['gateway_id']) && !isset($out[$m['gateway_id']])) {
				$out[$m['gateway_id']] = $m['gateway_id'];
			}
		}
		$memo = $out;
		return $out;
	}
	public static function sync_fee_expense($settlement_id, $fee, $date, $model, $jy, $jm, $account_id = 0) {
		global $wpdb;
		$ex = Lemomiz_FD_Database::table('expenses');
		$ref = 'settle:' . (int) $settlement_id;
		$eid = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$ex} WHERE source_ref = %s", $ref));
		if ((float) $fee <= 0) {
			if ($eid) {
				$wpdb->delete($ex, ['id' => $eid], ['%d']);
			}
			return;
		}
		$name = $model ? $model['name'] : 'درگاه';
		$data = [
			'expense_date' => $date,
			'category' => 'transaction_fee',
			'description' => 'کارمزد تراکنش تسویه‌ی ' . $name,
			'amount' => round((float) $fee, 2),
			'payer' => 'business',
			'payment_source' => 'business',
			'paid_to' => $name,
			'account_id' =>
				$account_id > 0
					? (int) $account_id
					: ($model && !empty($model['account_id'])
						? (int) $model['account_id']
						: null),
			'source_ref' => $ref,
			'note' =>
				'ثبت خودکار از تسویه‌ی ماهانه‌ی ' .
				Lemomiz_FD_Jalali::$months[max(1, (int) $jm)] .
				' ' .
				Lemomiz_FD_Jalali::to_persian_digits($jy),
			'updated_at' => current_time('mysql')
		];
		if ($eid) {
			$wpdb->update($ex, $data, ['id' => $eid]);
		} else {
			$data['created_by'] = get_current_user_id();
			$data['created_at'] = current_time('mysql');
			$wpdb->insert($ex, $data);
		}
	}
	public static function future_receivables($jy, $jm) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$end = substr($range['end'], 0, 10);
		return (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(net_expected_amount),0) FROM {$t} WHERE due_date > %s AND ( order_date IS NULL OR order_date <= %s ) AND paid_status <> 'cancelled' AND ( paid_status IN ('unpaid','partial') OR ( actual_paid_date IS NOT NULL AND actual_paid_date > %s ) )",
				$end,
				$end,
				$end
			)
		);
	}
	public static function overdue_receivables() {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$today = current_time('Y-m-d');
		return (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(net_expected_amount),0) FROM {$t} WHERE due_date < %s AND paid_status IN ('unpaid','partial')",
				$today
			)
		);
	}
	public static function upcoming_schedule($months = 6) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		$labels = [];
		$totals = [];
		$settled = [];
		$remaining = [];
		$by_model = [];
		$models = self::models();
		$mnames = [];
		$inst_ids = [];
		foreach ($models as $m) {
			$mnames[(int) $m['id']] = $m['name'];
			if ('installment' === $m['payment_type']) {
				$inst_ids[(int) $m['id']] = true;
			}
		}
		$pmt = Lemomiz_FD_Database::table('payment_models');
		for ($i = 0; $i < $months; $i++) {
			$tm = $cm - 1 + $i;
			$tjy = $cy + intdiv($tm, 12);
			$tjm = ($tm % 12) + 1;
			$range = Lemomiz_FD_Jalali::shamsi_month_range($tjy, $tjm);
			$s = substr($range['start'], 0, 10);
			$e = substr($range['end'], 0, 10);
			$labels[] = Lemomiz_FD_Jalali::$months[$tjm] . ' ' . Lemomiz_FD_Jalali::to_persian_digits($tjy);
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT payment_model_id, COALESCE(SUM(net_expected_amount),0) AS s FROM {$t} WHERE due_date BETWEEN %s AND %s AND payment_model_id IN (SELECT id FROM {$pmt} WHERE payment_type = 'installment') GROUP BY payment_model_id",
					$s,
					$e
				),
				ARRAY_A
			);
			$month_total = 0;
			foreach ($rows as $r) {
				$mid = (int) $r['payment_model_id'];
				if (!isset($by_model[$mid])) {
					$by_model[$mid] = [
						'name' => isset($mnames[$mid]) ? $mnames[$mid] : 'سایر',
						'data' => array_fill(0, $months, 0)
					];
				}
				$by_model[$mid]['data'][$i] = round((float) $r['s']);
				$month_total += (float) $r['s'];
			}
			$totals[] = round($month_total);
			$month_settled = 0.0;
			foreach (self::settlements_for_month($tjy, $tjm) as $st) {
				if (null !== $st['actual_received_amount'] && isset($inst_ids[(int) $st['payment_model_id']])) {
					$month_settled += (float) $st['actual_received_amount'];
				}
			}
			$settled[] = round($month_settled);
			$remaining[] = round(max(0, $month_total - $month_settled));
		}
		return [
			'labels' => $labels,
			'by_model' => $by_model,
			'totals' => $totals,
			'settled' => $settled,
			'remaining' => $remaining
		];
	}
	private static function receivables_where($args) {
		$where = ['1=1'];
		$vals = [];
		if (!empty($args['model_id'])) {
			$where[] = 'payment_model_id = %d';
			$vals[] = (int) $args['model_id'];
		}
		if (!empty($args['status'])) {
			$where[] = 'paid_status = %s';
			$vals[] = (string) $args['status'];
		}
		if (!empty($args['from'])) {
			$where[] = 'due_date >= %s';
			$vals[] = (string) $args['from'];
		}
		if (!empty($args['to'])) {
			$where[] = 'due_date <= %s';
			$vals[] = (string) $args['to'];
		}
		return [implode(' AND ', $where), $vals];
	}
	public static function list_receivables($args = []) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		[$where, $vals] = self::receivables_where($args);
		$limit = isset($args['limit']) ? max(1, min(500, (int) $args['limit'])) : 200;
		$offset = isset($args['offset']) ? max(0, (int) $args['offset']) : 0;
		$sql = "SELECT * FROM {$t} WHERE {$where} ORDER BY due_date ASC, order_id ASC LIMIT {$limit} OFFSET {$offset}";
		return $vals
			? (array) $wpdb->get_results($wpdb->prepare($sql, $vals), ARRAY_A)
			: (array) $wpdb->get_results($sql, ARRAY_A);
	}
	public static function count_receivables($args = []) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		[$where, $vals] = self::receivables_where($args);
		$sql = "SELECT COUNT(*) FROM {$t} WHERE {$where}";
		return (int) ($vals ? $wpdb->get_var($wpdb->prepare($sql, $vals)) : $wpdb->get_var($sql));
	}
	public static function month_summary($jy, $jm) {
		$c = self::month_cash($jy, $jm);
		return [
			'registered_sales' => $c['registered_sales'],
			'cash_receipt' => $c['cash_receipt'],
			'installment_due' => $c['installment_due'],
			'actual_received' => $c['actual_received'],
			'future' => self::future_receivables($jy, $jm),
			'overdue' => self::overdue_receivables(),
			'installment_sales' => $c['installment_sales'],
			'cash_sales' => $c['cash_sales'],
			'settled_actual' => isset($c['settled_actual']) ? $c['settled_actual'] : 0.0
		];
	}
	public static function unmatched_orders($jy, $jm) {
		$sales = Lemomiz_FD_WooCommerce_Reader::get_month_sales($jy, $jm);
		$models = self::models(true);
		$out = [];
		foreach ($sales['orders'] as $o) {
			if (self::is_card_to_card($o['payment_title'], $o['payment_method'])) {
				continue;
			}
			$m = self::match_model_for(
				$o['payment_title'],
				$o['payment_method'],
				$models,
				isset($o['date']) ? $o['date'] : ''
			);
			if (!$m) {
				$out[] = $o;
			}
		}
		return $out;
	}
	public static function settlements_for_month($jy, $jm) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('gateway_monthly_settlements');
		$rows = $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM {$t} WHERE jalali_year = %d AND jalali_month = %d", (int) $jy, (int) $jm),
			ARRAY_A
		);
		$out = [];
		foreach ((array) $rows as $r) {
			$out[(int) $r['payment_model_id']] = $r;
		}
		return $out;
	}
	public static function get_settlement($id) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('gateway_monthly_settlements');
		return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t} WHERE id = %d", (int) $id), ARRAY_A);
	}
	public static function monthly_aggregate($jy, $jm) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('payment_receivables');
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$start = substr($range['start'], 0, 10);
		$end = substr($range['end'], 0, 10);
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT payment_model_id,
					COUNT(DISTINCT order_id) AS order_count,
					COALESCE(SUM(gross_installment_amount),0) AS gross,
					COALESCE(SUM(fee_amount),0) AS fee,
					COALESCE(SUM(net_expected_amount),0) AS net
				FROM {$t}
				WHERE due_date BETWEEN %s AND %s AND payment_model_id > 0
				GROUP BY payment_model_id",
				$start,
				$end
			),
			ARRAY_A
		);
		$settlements = self::settlements_for_month($jy, $jm);
		$models = self::models();
		$mmap = [];
		foreach ($models as $m) {
			$mmap[(int) $m['id']] = $m;
		}
		$out = [];
		foreach ((array) $rows as $r) {
			$mid = (int) $r['payment_model_id'];
			$model = isset($mmap[$mid]) ? $mmap[$mid] : null;
			$fee_pct = $model ? (float) $model['fee_percent'] : 0.0;
			$st = isset($settlements[$mid]) ? $settlements[$mid] : null;
			$expected_net = (float) $r['net'];
			$extra_fee = $st ? (float) $st['extra_transaction_fee'] : 0.0;
			$actual = $st && null !== $st['actual_received_amount'] ? (float) $st['actual_received_amount'] : null;
			$net_in_hand = null !== $actual ? $actual : max(0, $expected_net - $extra_fee);
			$difference = null !== $actual ? round($actual - ($expected_net - $extra_fee), 2) : 0.0;
			$out[] = [
				'payment_model_id' => $mid,
				'gateway_name' => $model ? $model['name'] : ($st ? $st['gateway_key'] : 'نامشخص'),
				'order_count' => (int) $r['order_count'],
				'gross' => (float) $r['gross'],
				'fee_percent' => $fee_pct,
				'fee_amount' => (float) $r['fee'],
				'expected_net' => $expected_net,
				'extra_fee' => $extra_fee,
				'actual_received' => $actual,
				'net_in_hand' => $net_in_hand,
				'difference' => $difference,
				'status' => $st ? $st['settlement_status'] : 'unsettled',
				'actual_date' => $st ? $st['actual_received_date'] : null,
				'note' => $st ? $st['note'] : '',
				'settlement_id' => $st ? (int) $st['id'] : 0,
				'account_id' => self::settlement_account($st, $model),
				'default_account_id' => $model && !empty($model['account_id']) ? (int) $model['account_id'] : 0
			];
		}
		return $out;
	}
	/** Receivables of one model due in a Jalali month: exactly the rows monthly_aggregate() sums. */
	public static function month_receivables($jy, $jm, $model_id) {
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		return self::list_receivables([
			'model_id' => (int) $model_id,
			'from' => substr($range['start'], 0, 10),
			'to' => substr($range['end'], 0, 10),
			'limit' => 500
		]);
	}
	public static function receivable_status_labels() {
		return [
			'unpaid' => ['دریافت نشده', 'lmz-chip-muted'],
			'paid' => ['دریافت شد', 'lmz-chip-good'],
			'partial' => ['دریافت ناقص', 'lmz-chip-warn'],
			'mismatch' => ['مغایرت دارد', 'lmz-chip-danger'],
			'overdue' => ['عقب‌افتاده', 'lmz-chip-overdue'],
			'cancelled' => ['لغوشده', 'lmz-chip-muted']
		];
	}
	public static function save_settlement($jy, $jm, $model_id, $data) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('gateway_monthly_settlements');
		$recv = Lemomiz_FD_Database::table('payment_receivables');
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$start = substr($range['start'], 0, 10);
		$end = substr($range['end'], 0, 10);
		$model = self::get_model($model_id);
		$gateway_key = $model ? $model['name'] : (isset($data['gateway_key']) ? $data['gateway_key'] : '');
		$agg = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(gross_installment_amount),0) AS gross, COALESCE(SUM(fee_amount),0) AS fee, COALESCE(SUM(net_expected_amount),0) AS net
				 FROM {$recv} WHERE due_date BETWEEN %s AND %s AND payment_model_id = %d",
				$start,
				$end,
				(int) $model_id
			),
			ARRAY_A
		);
		$expected_gross = $agg ? (float) $agg['gross'] : 0.0;
		$gateway_fee = $agg ? (float) $agg['fee'] : 0.0;
		$expected_net = $agg ? (float) $agg['net'] : 0.0;
		$extra_fee = isset($data['extra_transaction_fee']) ? (float) $data['extra_transaction_fee'] : 0.0;
		$actual =
			isset($data['actual_received_amount']) && '' !== $data['actual_received_amount']
				? (float) $data['actual_received_amount']
				: null;
		$diff = null !== $actual ? round($actual - ($expected_net - $extra_fee), 2) : 0.0;
		$status = isset($data['settlement_status']) ? $data['settlement_status'] : 'settled';
		$now = current_time('mysql');
		$row = [
			'jalali_year' => (int) $jy,
			'jalali_month' => (int) $jm,
			'gateway_key' => $gateway_key,
			'payment_model_id' => (int) $model_id,
			'expected_gross_amount' => $expected_gross,
			'gateway_fee_amount' => $gateway_fee,
			'expected_net_amount' => $expected_net,
			'extra_transaction_fee' => $extra_fee,
			'actual_received_amount' => $actual,
			'difference_amount' => $diff,
			'settlement_status' => $status,
			'account_id' => !empty($data['account_id'])
				? (int) $data['account_id']
				: ($model && !empty($model['account_id'])
					? (int) $model['account_id']
					: null),
			'actual_received_date' => !empty($data['actual_received_date']) ? $data['actual_received_date'] : null,
			'note' => isset($data['note']) ? $data['note'] : '',
			'updated_at' => $now
		];
		$id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$t} WHERE jalali_year = %d AND jalali_month = %d AND payment_model_id = %d",
				(int) $jy,
				(int) $jm,
				(int) $model_id
			)
		);
		if ($id) {
			$wpdb->update($t, $row, ['id' => $id]);
		} else {
			$row['created_by'] = get_current_user_id();
			$row['created_at'] = $now;
			$wpdb->insert($t, $row);
			$id = (int) $wpdb->insert_id;
		}
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$recv} SET settlement_id = %d, updated_at = %s WHERE due_date BETWEEN %s AND %s AND payment_model_id = %d",
				$id,
				$now,
				$start,
				$end,
				(int) $model_id
			)
		);
		$pay_date = !empty($row['actual_received_date']) ? $row['actual_received_date'] : $end;
		if ('settled' === $status) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$recv} SET paid_status = 'paid', actual_paid_amount = net_expected_amount, actual_paid_date = %s, difference_amount = 0 WHERE settlement_id = %d AND paid_status IN ('unpaid','overdue','paid')",
					$pay_date,
					$id
				)
			);
		} else {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$recv} SET paid_status = 'unpaid', actual_paid_amount = NULL, actual_paid_date = NULL WHERE settlement_id = %d AND paid_status = 'paid' AND actual_paid_amount = net_expected_amount",
					$id
				)
			);
		}
		self::sync_fee_expense(
			$id,
			null !== $actual ? $extra_fee : 0,
			$pay_date,
			$model,
			$jy,
			$jm,
			(int) $row['account_id']
		);
		return $id;
	}
	public static function delete_settlement($id) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('gateway_monthly_settlements');
		$recv = Lemomiz_FD_Database::table('payment_receivables');
		$now = current_time('mysql');
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$recv} SET paid_status = 'unpaid', actual_paid_amount = NULL, actual_paid_date = NULL WHERE settlement_id = %d AND paid_status = 'paid' AND actual_paid_amount = net_expected_amount",
				(int) $id
			)
		);
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$recv} SET settlement_id = NULL, updated_at = %s WHERE settlement_id = %d",
				$now,
				(int) $id
			)
		);
		self::sync_fee_expense($id, 0, '', null, 0, 1);
		$wpdb->delete($t, ['id' => (int) $id], ['%d']);
		return true;
	}
	public static function settlement_difference_month($jy, $jm) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('gateway_monthly_settlements');
		return (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(difference_amount),0) FROM {$t} WHERE jalali_year = %d AND jalali_month = %d",
				(int) $jy,
				(int) $jm
			)
		);
	}
	public static function settlement_extra_fee_month($jy, $jm) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('gateway_monthly_settlements');
		return (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(extra_transaction_fee),0) FROM {$t} WHERE jalali_year = %d AND jalali_month = %d",
				(int) $jy,
				(int) $jm
			)
		);
	}
}
