<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Api_Events {
	private static $acc_space = null;
	public static function kinds() {
		return [
			'expense',
			'deposit',
			'withdrawal',
			'transfer',
			'salary_payment',
			'salary_accrual',
			'loan_installment',
			'gateway_settlement',
			'gateway_instant',
			'card_to_card'
		];
	}
	private static function t($k) {
		return Lemomiz_FD_Database::table($k);
	}
	private static function space_of($acc) {
		if (null === self::$acc_space) {
			global $wpdb;
			self::$acc_space = [];
			foreach ((array) $wpdb->get_results('SELECT id, space_id FROM ' . self::t('fin_accounts'), ARRAY_A) as $r) {
				self::$acc_space[(int) $r['id']] = (int) $r['space_id'] > 0 ? (int) $r['space_id'] : null;
			}
		}
		return null !== $acc && isset(self::$acc_space[(int) $acc]) ? self::$acc_space[(int) $acc] : null;
	}
	private static function txt($v) {
		$v = null === $v ? '' : trim((string) $v);
		return '' === $v ? null : $v;
	}
	private static function ym($jy, $jm) {
		return (int) $jy . '-' . str_pad((string) (int) $jm, 2, '0', STR_PAD_LEFT);
	}
	private static function make(
		$uid,
		$kind,
		$date,
		$cents,
		$acc,
		$to,
		$cat,
		$person,
		$loan,
		$purpose,
		$realized,
		$cp,
		$ref,
		$desc,
		$meta,
		$updated
	) {
		$acc = Lemomiz_FD_Api::int_or_null($acc);
		$to = Lemomiz_FD_Api::int_or_null($to);
		$e = [
			'uid' => $uid,
			'kind' => $kind,
			'date' => $date,
			'amount' => Lemomiz_FD_Api::cents_to_str($cents),
			'account_id' => $acc,
			'to_account_id' => $to,
			'space_id' => self::space_of($acc),
			'to_space_id' => self::space_of($to),
			'category_key' => self::txt($cat),
			'person_id' => Lemomiz_FD_Api::int_or_null($person),
			'loan_id' => Lemomiz_FD_Api::int_or_null($loan),
			'purpose' => self::txt($purpose),
			'is_realized' => (bool) $realized,
			'counterparty' => self::txt($cp),
			'reference' => self::txt($ref),
			'description' => self::txt($desc),
			'meta' => empty($meta) ? new stdClass() : $meta
		];
		$checksum = hash('sha256', (string) wp_json_encode($e, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
		$e['updated_at'] = null === $updated ? null : Lemomiz_FD_Api::iso($updated);
		$e['checksum'] = $checksum;
		return $e;
	}
	private static function upd($r) {
		return !empty($r['updated_at']) && 0 !== strpos((string) $r['updated_at'], '0000')
			? $r['updated_at']
			: $r['created_at'] ?? '';
	}
	private static function where($col, $f, $id_col = 'id') {
		global $wpdb;
		if (isset($f['ids'])) {
			$ids = array_map('intval', (array) $f['ids']);
			$ids = empty($ids) ? [0] : $ids;
			return $id_col . ' IN (' . implode(',', $ids) . ')';
		}
		return $wpdb->prepare("{$col} BETWEEN %s AND %s", $f['from'], $f['to']);
	}
	private static function expenses($f) {
		global $wpdb;
		$w = self::where('expense_date', $f);
		$rows = (array) $wpdb->get_results(
			'SELECT id, expense_date, category, description, amount, payer, payment_source, paid_to, account_id, source_ref, is_realized, created_at, updated_at FROM ' .
				self::t('expenses') .
				" WHERE {$w}",
			ARRAY_A
		);
		$out = [];
		foreach ($rows as $r) {
			$out[] = self::make(
				'expense:' . (int) $r['id'],
				'expense',
				Lemomiz_FD_Api::date_or_null($r['expense_date']),
				Lemomiz_FD_Api::to_cents($r['amount']),
				$r['account_id'],
				null,
				$r['category'],
				null,
				null,
				null,
				1 === (int) $r['is_realized'],
				$r['paid_to'],
				$r['source_ref'],
				$r['description'],
				[
					'payment_source' => self::txt($r['payment_source']),
					'payer' => self::txt($r['payer']),
					'source_ref' => self::txt($r['source_ref'])
				],
				self::upd($r)
			);
		}
		return $out;
	}
	private static function fin_tx($f) {
		global $wpdb;
		$w = self::where('tx_date', $f);
		$rows = (array) $wpdb->get_results(
			'SELECT id, tx_date, tx_type, account_id, to_account_id, amount, title, purpose, person_id, loan_id, created_at, updated_at FROM ' .
				self::t('fin_tx') .
				" WHERE {$w}",
			ARRAY_A
		);
		$out = [];
		foreach ($rows as $r) {
			$type = (string) $r['tx_type'];
			if (!in_array($type, ['deposit', 'withdrawal', 'transfer'], true)) {
				continue;
			}
			$is_t = 'transfer' === $type;
			$out[] = self::make(
				'fin_tx:' . (int) $r['id'],
				$type,
				Lemomiz_FD_Api::date_or_null($r['tx_date']),
				Lemomiz_FD_Api::to_cents($r['amount']),
				$r['account_id'],
				$is_t ? $r['to_account_id'] : null,
				null,
				$is_t ? null : $r['person_id'],
				$is_t ? null : $r['loan_id'],
				$is_t ? null : $r['purpose'],
				true,
				null,
				null,
				$r['title'],
				[],
				self::upd($r)
			);
		}
		return $out;
	}
	private static function salary_payments($f) {
		global $wpdb;
		$w = self::where('pay_date', $f);
		$rows = (array) $wpdb->get_results(
			'SELECT id, personnel_id, jalali_year, jalali_month, pay_date, amount, account_id, to_account_id, created_at, updated_at FROM ' .
				self::t('personnel_payments') .
				" WHERE {$w}",
			ARRAY_A
		);
		$out = [];
		foreach ($rows as $r) {
			$out[] = self::make(
				'salary_payment:' . (int) $r['id'],
				'salary_payment',
				Lemomiz_FD_Api::date_or_null($r['pay_date']),
				Lemomiz_FD_Api::to_cents($r['amount']),
				$r['account_id'],
				$r['to_account_id'],
				null,
				$r['personnel_id'],
				null,
				null,
				true,
				null,
				null,
				null,
				['jalali_year' => (int) $r['jalali_year'], 'jalali_month' => (int) $r['jalali_month']],
				self::upd($r)
			);
		}
		return $out;
	}
	private static function installments($f) {
		global $wpdb;
		$li = self::t('loan_installments');
		$lo = self::t('loans');
		$w = isset($f['ids']) ? self::where('', $f, 'i.id') : self::where('COALESCE(i.paid_date, i.due_date)', $f);
		$rows = (array) $wpdb->get_results(
			"SELECT i.id, i.loan_id, i.installment_no, i.due_date, i.amount, i.paid_date, i.paid_amount, i.account_id, i.created_at, i.updated_at, l.lender_name FROM {$li} i LEFT JOIN {$lo} l ON l.id = i.loan_id WHERE i.status = 'paid' AND {$w}",
			ARRAY_A
		);
		$out = [];
		foreach ($rows as $r) {
			$out[] = self::make(
				'loan_installment:' . (int) $r['id'],
				'loan_installment',
				Lemomiz_FD_Api::date_or_null($r['paid_date'] ? $r['paid_date'] : $r['due_date']),
				Lemomiz_FD_Api::to_cents($r['paid_amount']),
				$r['account_id'],
				null,
				null,
				null,
				$r['loan_id'],
				null,
				true,
				$r['lender_name'],
				null,
				null,
				[
					'installment_no' => (int) $r['installment_no'],
					'due_date' => Lemomiz_FD_Api::date_or_null($r['due_date']),
					'scheduled_amount' => Lemomiz_FD_Api::money($r['amount'])
				],
				self::upd($r)
			);
		}
		return $out;
	}
	private static function accruals($from, $to, $only_person = null) {
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		$out = [];
		foreach (Lemomiz_FD_Personnel::all() as $p) {
			if (null !== $only_person && (int) $p['id'] !== (int) $only_person) {
				continue;
			}
			$start =
				!empty($p['start_date']) && '0000-00-00' !== $p['start_date']
					? (string) $p['start_date']
					: (!empty($p['created_at'])
						? substr((string) $p['created_at'], 0, 10)
						: '');
			if ('' === $start) {
				continue;
			}
			$g = explode('-', $start);
			$j = Lemomiz_FD_Jalali::gregorian_to_jalali((int) $g[0], (int) $g[1], (int) $g[2]);
			$y = (int) $j[0];
			$m = (int) $j[1];
			$guard = 0;
			while (($y < (int) $cy || ($y === (int) $cy && $m <= (int) $cm)) && $guard++ < 240) {
				$rg = Lemomiz_FD_Jalali::shamsi_month_range($y, $m);
				$date = substr($rg['end'], 0, 10);
				if ($date >= $from && $date <= $to) {
					$amt = Lemomiz_FD_Personnel::salary_for($p, $y, $m);
					if ($amt > 0) {
						$out[] = self::make(
							'salary_accrual:' . (int) $p['id'] . ':' . self::ym($y, $m),
							'salary_accrual',
							$date,
							Lemomiz_FD_Api::to_cents($amt),
							null,
							null,
							null,
							$p['id'],
							null,
							null,
							true,
							null,
							null,
							null,
							['jalali_year' => $y, 'jalali_month' => $m],
							null
						);
					}
				}
				$m++;
				if ($m > 12) {
					$m = 1;
					$y++;
				}
			}
		}
		return $out;
	}
	private static function settlement_rows($extra = '') {
		global $wpdb;
		$st = self::t('gateway_monthly_settlements');
		$pm = self::t('payment_models');
		return (array) $wpdb->get_results(
			"SELECT s.id AS sid, s.payment_model_id AS mid, s.jalali_year AS jy, s.jalali_month AS jm, s.actual_received_amount, s.extra_transaction_fee, s.gateway_fee_amount, s.expected_net_amount, s.actual_received_date AS d, s.created_at, s.updated_at, CASE WHEN s.account_id > 0 THEN s.account_id ELSE m.account_id END AS acc, m.name AS mname FROM {$st} s INNER JOIN {$pm} m ON m.id = s.payment_model_id WHERE ( s.account_id > 0 OR m.account_id > 0 ) AND s.actual_received_amount IS NOT NULL {$extra}",
			ARRAY_A
		);
	}
	private static function settlements($from, $to, $extra = '') {
		global $wpdb;
		$x =
			'' !== $extra
				? $extra
				: $wpdb->prepare(
					'AND ( s.actual_received_date IS NULL OR s.actual_received_date BETWEEN %s AND %s )',
					$from,
					$to
				);
		$out = [];
		$rows = self::settlement_rows($x);
		$sacc = [];
		foreach ($rows as $r) {
			$sacc[(int) $r['sid']] = (int) $r['acc'];
		}
		$splits = Lemomiz_FD_Gateway::settlement_splits($sacc);
		foreach ($rows as $r) {
			$d = Lemomiz_FD_Api::date_or_null($r['d']);
			if (null === $d) {
				$rg = Lemomiz_FD_Jalali::shamsi_month_range((int) $r['jy'], (int) $r['jm']);
				$d = substr($rg['end'], 0, 10);
			}
			if ('' === $extra && ($d < $from || $d > $to)) {
				continue;
			}
			$act = Lemomiz_FD_Api::to_cents($r['actual_received_amount']);
			$fee = Lemomiz_FD_Api::to_cents(null === $r['extra_transaction_fee'] ? 0 : $r['extra_transaction_fee']);
			$uid = 'gw_settlement:' . (int) $r['mid'] . ':' . self::ym($r['jy'], $r['jm']);
			$rest = $act + $fee;
			foreach ($splits[(int) $r['sid']] ?? [] as $sp) {
				$sc = Lemomiz_FD_Api::to_cents($sp['amount']);
				$rest -= $sc;
				$out[] = self::make(
					$uid . ':a' . $sp['acc'],
					'gateway_settlement',
					$d,
					$sc,
					$sp['acc'],
					null,
					null,
					null,
					null,
					null,
					true,
					$r['mname'],
					null,
					null,
					[
						'payment_model_id' => (int) $r['mid'],
						'jalali_year' => (int) $r['jy'],
						'jalali_month' => (int) $r['jm'],
						'split_of' => $uid,
						'receivable_count' => (int) $sp['count']
					],
					self::upd($r)
				);
			}
			$out[] = self::make(
				$uid,
				'gateway_settlement',
				$d,
				$rest,
				$r['acc'],
				null,
				null,
				null,
				null,
				null,
				true,
				$r['mname'],
				null,
				null,
				[
					'payment_model_id' => (int) $r['mid'],
					'jalali_year' => (int) $r['jy'],
					'jalali_month' => (int) $r['jm'],
					'actual_received' => Lemomiz_FD_Api::money($r['actual_received_amount']),
					'extra_transaction_fee' => Lemomiz_FD_Api::cents_to_str($fee),
					'gateway_fee_amount' => Lemomiz_FD_Api::money($r['gateway_fee_amount']),
					'expected_net_amount' => Lemomiz_FD_Api::money($r['expected_net_amount'])
				],
				self::upd($r)
			);
		}
		return $out;
	}
	private static function instants($from, $to, $only_mid = null) {
		global $wpdb;
		$done = [];
		foreach (self::settlement_rows() as $r) {
			$done[(int) $r['mid']][(int) $r['jy'] * 100 + (int) $r['jm']] = true;
		}
		$gf = explode('-', $from);
		$jf = Lemomiz_FD_Jalali::gregorian_to_jalali((int) $gf[0], (int) $gf[1], (int) $gf[2]);
		$gt = explode('-', $to);
		$jt = Lemomiz_FD_Jalali::gregorian_to_jalali((int) $gt[0], (int) $gt[1], (int) $gt[2]);
		$qs = substr(Lemomiz_FD_Jalali::shamsi_month_range((int) $jf[0], (int) $jf[1])['start'], 0, 10);
		$qe = substr(Lemomiz_FD_Jalali::shamsi_month_range((int) $jt[0], (int) $jt[1])['end'], 0, 10);
		$today = current_time('Y-m-d');
		if ($qe > $today) {
			$qe = $today;
		}
		if ($qs > $qe) {
			return [];
		}
		$rv = self::t('payment_receivables');
		$pm = self::t('payment_models');
		$mw = null !== $only_mid ? $wpdb->prepare(' AND r.payment_model_id = %d', (int) $only_mid) : '';
		$cash = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT r.payment_model_id AS mid, r.due_date AS d, r.net_expected_amount AS amt, CASE WHEN r.account_id > 0 THEN r.account_id ELSE m.account_id END AS acc, m.account_id AS macc, m.name AS mname FROM {$rv} r INNER JOIN {$pm} m ON m.id = r.payment_model_id WHERE m.payment_type = 'cash' AND ( r.account_id > 0 OR m.account_id > 0 ) AND r.paid_status <> 'cancelled' AND r.due_date <= %s AND r.due_date BETWEEN %s AND %s{$mw}",
				$today,
				$qs,
				$qe
			),
			ARRAY_A
		);
		$grp = [];
		foreach ($cash as $r) {
			$g = explode('-', substr((string) $r['d'], 0, 10));
			$j = Lemomiz_FD_Jalali::gregorian_to_jalali((int) $g[0], (int) $g[1], (int) $g[2]);
			$mk = (int) $j[0] * 100 + (int) $j[1];
			$mid = (int) $r['mid'];
			if (!empty($done[$mid][$mk])) {
				continue;
			}
			$k = $mid . '_' . $mk . '_' . (int) $r['acc'];
			if (!isset($grp[$k])) {
				$grp[$k] = [
					'mid' => $mid,
					'acc' => (int) $r['acc'],
					'sfx' => (int) $r['acc'] === (int) $r['macc'] ? '' : ':a' . (int) $r['acc'],
					'date' => $r['d'],
					'jy' => (int) $j[0],
					'jm' => (int) $j[1],
					'mname' => $r['mname'],
					'cents' => 0,
					'n' => 0
				];
			}
			$grp[$k]['cents'] += Lemomiz_FD_Api::to_cents($r['amt']);
			$grp[$k]['n']++;
			if ((string) $r['d'] > (string) $grp[$k]['date']) {
				$grp[$k]['date'] = $r['d'];
			}
		}
		$out = [];
		foreach ($grp as $g) {
			$d = substr((string) $g['date'], 0, 10);
			if ($d < $from || $d > $to) {
				continue;
			}
			$out[] = self::make(
				'gw_instant:' . $g['mid'] . ':' . self::ym($g['jy'], $g['jm']) . $g['sfx'],
				'gateway_instant',
				$d,
				$g['cents'],
				$g['acc'],
				null,
				null,
				null,
				null,
				null,
				true,
				$g['mname'],
				null,
				null,
				[
					'payment_model_id' => $g['mid'],
					'jalali_year' => $g['jy'],
					'jalali_month' => $g['jm'],
					'receivable_count' => $g['n']
				],
				null
			);
		}
		return $out;
	}
	private static function c2c($from, $to, $extra = '') {
		global $wpdb;
		$rv = self::t('payment_receivables');
		$x =
			'' !== $extra
				? $extra
				: $wpdb->prepare('AND COALESCE(actual_paid_date, due_date) BETWEEN %s AND %s', $from, $to);
		$rows = (array) $wpdb->get_results(
			"SELECT order_id, installment_number, order_number, account_id, actual_paid_date, due_date, actual_paid_amount, fee_amount, created_at, updated_at FROM {$rv} WHERE ( payment_model_id = 0 OR payment_model_id IS NULL ) AND account_id IS NOT NULL AND account_id > 0 AND actual_paid_amount IS NOT NULL {$x}",
			ARRAY_A
		);
		$out = [];
		foreach ($rows as $r) {
			$act = Lemomiz_FD_Api::to_cents($r['actual_paid_amount']);
			$fee = Lemomiz_FD_Api::to_cents(null === $r['fee_amount'] ? 0 : $r['fee_amount']);
			$out[] = self::make(
				'c2c:' . (int) $r['order_id'] . ':' . (int) $r['installment_number'],
				'card_to_card',
				Lemomiz_FD_Api::date_or_null($r['actual_paid_date'] ? $r['actual_paid_date'] : $r['due_date']),
				$act + $fee,
				$r['account_id'],
				null,
				null,
				null,
				null,
				null,
				true,
				null,
				$r['order_number'],
				null,
				[
					'order_id' => (int) $r['order_id'],
					'actual_paid_amount' => Lemomiz_FD_Api::cents_to_str($act),
					'fee_amount' => Lemomiz_FD_Api::cents_to_str($fee)
				],
				self::upd($r)
			);
		}
		return $out;
	}
	public static function sort(&$events) {
		usort($events, function ($a, $b) {
			$c = strcmp((string) $a['date'], (string) $b['date']);
			return 0 !== $c ? $c : strcmp($a['uid'], $b['uid']);
		});
	}
	public static function range($from, $to, $kinds = null) {
		$want = function ($k) use ($kinds) {
			return null === $kinds || in_array($k, $kinds, true);
		};
		$f = ['from' => $from, 'to' => $to];
		$out = [];
		if ($want('expense')) {
			$out = array_merge($out, self::expenses($f));
		}
		if ($want('deposit') || $want('withdrawal') || $want('transfer')) {
			foreach (self::fin_tx($f) as $e) {
				if ($want($e['kind'])) {
					$out[] = $e;
				}
			}
		}
		if ($want('salary_payment')) {
			$out = array_merge($out, self::salary_payments($f));
		}
		if ($want('salary_accrual')) {
			$out = array_merge($out, self::accruals($from, $to));
		}
		if ($want('loan_installment')) {
			$out = array_merge($out, self::installments($f));
		}
		if ($want('gateway_settlement')) {
			$out = array_merge($out, self::settlements($from, $to));
		}
		if ($want('gateway_instant')) {
			$out = array_merge($out, self::instants($from, $to));
		}
		if ($want('card_to_card')) {
			$out = array_merge($out, self::c2c($from, $to));
		}
		self::sort($out);
		return $out;
	}
	public static function lookup($uids) {
		global $wpdb;
		$simple = ['expense' => [], 'fin_tx' => [], 'salary_payment' => [], 'loan_installment' => []];
		$found = [];
		foreach ($uids as $uid) {
			$uid = (string) $uid;
			if (preg_match('/^(expense|fin_tx|salary_payment|loan_installment):([1-9]\d{0,18})$/', $uid, $m)) {
				$simple[$m[1]][] = (int) $m[2];
				continue;
			}
			$ev = [];
			if (
				preg_match('/^salary_accrual:([1-9]\d{0,18}):(\d{4})-(\d{2})$/', $uid, $m) &&
				(int) $m[3] >= 1 &&
				(int) $m[3] <= 12
			) {
				$rg = Lemomiz_FD_Jalali::shamsi_month_range((int) $m[2], (int) $m[3]);
				$d = substr($rg['end'], 0, 10);
				$ev = self::accruals($d, $d, (int) $m[1]);
			} elseif (preg_match('/^gw_settlement:([1-9]\d{0,18}):(\d{4})-(\d{2})(?::a[1-9]\d{0,18})?$/', $uid, $m)) {
				$ev = self::settlements(
					'',
					'',
					$wpdb->prepare(
						'AND s.payment_model_id = %d AND s.jalali_year = %d AND s.jalali_month = %d',
						(int) $m[1],
						(int) $m[2],
						(int) $m[3]
					)
				);
			} elseif (
				preg_match('/^gw_instant:([1-9]\d{0,18}):(\d{4})-(\d{2})(?::a[1-9]\d{0,18})?$/', $uid, $m) &&
				(int) $m[3] >= 1 &&
				(int) $m[3] <= 12
			) {
				$rg = Lemomiz_FD_Jalali::shamsi_month_range((int) $m[2], (int) $m[3]);
				$ev = self::instants(substr($rg['start'], 0, 10), substr($rg['end'], 0, 10), (int) $m[1]);
			} elseif (preg_match('/^c2c:([1-9]\d{0,18}):(\d{1,9})$/', $uid, $m)) {
				$ev = self::c2c(
					'',
					'',
					$wpdb->prepare('AND order_id = %d AND installment_number = %d', (int) $m[1], (int) $m[2])
				);
			}
			foreach ($ev as $e) {
				if ($e['uid'] === $uid) {
					$found[$uid] = $e;
				}
			}
		}
		$batch = [
			'expense' => [__CLASS__, 'expenses'],
			'fin_tx' => [__CLASS__, 'fin_tx'],
			'salary_payment' => [__CLASS__, 'salary_payments'],
			'loan_installment' => [__CLASS__, 'installments']
		];
		foreach ($simple as $k => $ids) {
			if (empty($ids)) {
				continue;
			}
			foreach (call_user_func($batch[$k], ['ids' => $ids]) as $e) {
				$found[$e['uid']] = $e;
			}
		}
		$out_found = [];
		$missing = [];
		foreach ($uids as $uid) {
			if (isset($found[$uid])) {
				$out_found[] = $found[$uid];
			} else {
				$missing[] = (string) $uid;
			}
		}
		return ['found' => $out_found, 'missing' => $missing];
	}
}
