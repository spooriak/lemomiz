<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Finspace {
	public static function space_types() {
		return ['business' => 'کسب‌وکار', 'personal' => 'شخصی', 'shared' => 'مشترک'];
	}
	public static function user_space_types() {
		return ['personal' => 'شخصی', 'shared' => 'مشترک'];
	}
	public static function business_space_id() {
		static $bid = null;
		if (null !== $bid) {
			return $bid;
		}
		$bid = 0;
		foreach (self::spaces() as $sp) {
			if ('business' === $sp['space_type']) {
				$bid = (int) $sp['id'];
				break;
			}
		}
		return $bid;
	}
	public static function default_account_id() {
		$bid = self::business_space_id();
		foreach (self::accounts(true) as $a) {
			if ((int) $a['space_id'] === $bid) {
				return (int) $a['id'];
			}
		}
		return 0;
	}
	public static function gateway_inflows($as_lines = false) {
		global $wpdb;
		$st = Lemomiz_FD_Database::table('gateway_monthly_settlements');
		$pm = Lemomiz_FD_Database::table('payment_models');
		$rv = Lemomiz_FD_Database::table('payment_receivables');
		$sums = [];
		$lines = [];
		$done = [];
		$rows = (array) $wpdb->get_results(
			"SELECT s.id AS sid, s.payment_model_id AS mid, s.jalali_year AS jy, s.jalali_month AS jm, ( s.actual_received_amount + COALESCE(s.extra_transaction_fee,0) ) AS amt, s.actual_received_date AS d, CASE WHEN s.account_id > 0 THEN s.account_id ELSE m.account_id END AS acc, m.name AS mname FROM {$st} s INNER JOIN {$pm} m ON m.id = s.payment_model_id WHERE ( s.account_id > 0 OR m.account_id > 0 ) AND s.actual_received_amount IS NOT NULL",
			ARRAY_A
		);
		$sacc = [];
		foreach ($rows as $r) {
			$sacc[(int) $r['sid']] = (int) $r['acc'];
		}
		$splits = Lemomiz_FD_Gateway::settlement_splits($sacc);
		foreach ($rows as $r) {
			$acc = (int) $r['acc'];
			$done[(int) $r['mid']][(int) $r['jy'] * 100 + (int) $r['jm']] = true;
			$d = $r['d'];
			if (!$d) {
				$rg = Lemomiz_FD_Jalali::shamsi_month_range((int) $r['jy'], (int) $r['jm']);
				$d = substr($rg['end'], 0, 10);
			}
			$title =
				$r['mname'] .
				'، ' .
				Lemomiz_FD_Jalali::$months[(int) $r['jm']] .
				' ' .
				Lemomiz_FD_Jalali::to_persian_digits($r['jy']);
			$amt = (float) $r['amt'];
			foreach ($splits[(int) $r['sid']] ?? [] as $sp) {
				$amt -= $sp['amount'];
				$sums[$sp['acc']] = ($sums[$sp['acc']] ?? 0) + $sp['amount'];
				$lines[] = [
					'acc' => $sp['acc'],
					'date' => $d,
					'kind' => 'تسویه درگاه',
					'title' => $title . ' (' . Lemomiz_FD_Jalali::to_persian_digits($sp['count']) . ' تراکنش)',
					'amount' => $sp['amount']
				];
			}
			$amt = round($amt, 2);
			$sums[$acc] = ($sums[$acc] ?? 0) + $amt;
			$lines[] = ['acc' => $acc, 'date' => $d, 'kind' => 'تسویه درگاه', 'title' => $title, 'amount' => $amt];
		}
		$cash = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT r.payment_model_id AS mid, r.due_date AS d, r.net_expected_amount AS amt, CASE WHEN r.account_id > 0 THEN r.account_id ELSE m.account_id END AS acc, m.name AS mname FROM {$rv} r INNER JOIN {$pm} m ON m.id = r.payment_model_id WHERE m.payment_type = 'cash' AND ( r.account_id > 0 OR m.account_id > 0 ) AND r.paid_status <> 'cancelled' AND r.due_date <= %s",
				current_time('Y-m-d')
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
					'acc' => (int) $r['acc'],
					'date' => $r['d'],
					'jy' => (int) $j[0],
					'jm' => (int) $j[1],
					'mname' => $r['mname'],
					'amount' => 0.0
				];
			}
			$grp[$k]['amount'] += (float) $r['amt'];
			if ((string) $r['d'] > (string) $grp[$k]['date']) {
				$grp[$k]['date'] = $r['d'];
			}
		}
		$c2c = (array) $wpdb->get_results(
			"SELECT account_id AS acc, actual_paid_date AS d, ( actual_paid_amount + COALESCE(fee_amount,0) ) AS amt, order_number AS num FROM {$rv} WHERE ( payment_model_id = 0 OR payment_model_id IS NULL ) AND account_id IS NOT NULL AND account_id > 0 AND actual_paid_amount IS NOT NULL",
			ARRAY_A
		);
		foreach ($c2c as $r) {
			$sums[(int) $r['acc']] = ($sums[(int) $r['acc']] ?? 0) + (float) $r['amt'];
			$lines[] = [
				'acc' => (int) $r['acc'],
				'date' => $r['d'],
				'kind' => 'کارت به کارت',
				'title' => 'سفارش #' . Lemomiz_FD_Jalali::to_persian_digits($r['num']),
				'amount' => (float) $r['amt']
			];
		}
		foreach ($grp as $g) {
			$sums[$g['acc']] = ($sums[$g['acc']] ?? 0) + $g['amount'];
			$lines[] = [
				'acc' => $g['acc'],
				'date' => $g['date'],
				'kind' => 'واریز لحظه‌ای درگاه',
				'title' =>
					$g['mname'] .
					'، ' .
					Lemomiz_FD_Jalali::$months[$g['jm']] .
					' ' .
					Lemomiz_FD_Jalali::to_persian_digits($g['jy']),
				'amount' => $g['amount']
			];
		}
		return $as_lines ? $lines : $sums;
	}
	public static function create_personal_space($person_name) {
		global $wpdb;
		$now = current_time('mysql');
		$wpdb->insert(Lemomiz_FD_Database::table('fin_spaces'), [
			'name' => $person_name,
			'space_type' => 'personal',
			'sort_order' => 10,
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now
		]);
		$sid = (int) $wpdb->insert_id;
		if ($sid) {
			$wpdb->insert(Lemomiz_FD_Database::table('fin_accounts'), [
				'space_id' => $sid,
				'name' => 'حساب اصلی',
				'account_type' => 'bank',
				'opening_balance' => 0,
				'is_active' => 1,
				'created_at' => $now,
				'updated_at' => $now
			]);
		}
		return $sid;
	}
	public static function space_debts() {
		global $wpdb;
		$bid = self::business_space_id();
		$space = [];
		$owner = [];
		$pspace = [];
		foreach (self::accounts() as $a) {
			$space[(int) $a['id']] = (int) $a['space_id'];
		}
		foreach (Lemomiz_FD_Personnel::all() as $p) {
			if (!empty($p['space_id'])) {
				$owner[(int) $p['space_id']] = $p;
				$pspace[(int) $p['id']] = (int) $p['space_id'];
			}
		}
		$out = [];
		foreach (self::spaces() as $sp) {
			$sid = (int) $sp['id'];
			if ($sid === $bid) {
				continue;
			}
			$out[$sid] = [
				'paid' => 0.0,
				'to_biz' => 0.0,
				'from_biz' => 0.0,
				'gw' => 0.0,
				'salary' => 0.0,
				'salary_paid' => 0.0,
				'debt_paid' => 0.0,
				'withdrawal' => 0.0,
				'person' => isset($owner[$sid]) ? $owner[$sid]['full_name'] : '',
				'debt' => 0.0
			];
		}
		foreach (self::sum_by('expenses', 'account_id', 'amount', 'is_realized = 1') as $acc => $amt) {
			$sid = $space[(int) $acc] ?? 0;
			if (isset($out[$sid])) {
				$out[$sid]['paid'] += (float) $amt;
			}
		}
		foreach (self::sum_by('loan_installments', 'account_id', 'paid_amount', "status = 'paid'") as $acc => $amt) {
			$sid = $space[(int) $acc] ?? 0;
			if (isset($out[$sid])) {
				$out[$sid]['paid'] += (float) $amt;
			}
		}
		foreach (self::gateway_inflows() as $acc => $amt) {
			$sid = $space[(int) $acc] ?? 0;
			if (isset($out[$sid])) {
				$out[$sid]['gw'] += (float) $amt;
			}
		}
		$ppt = Lemomiz_FD_Database::table('personnel_payments');
		$prs = (array) $wpdb->get_results(
			"SELECT personnel_id AS pid, account_id AS acc, COALESCE(SUM(amount),0) AS s FROM {$ppt} GROUP BY personnel_id, account_id",
			ARRAY_A
		);
		foreach ($prs as $r) {
			$sa = $space[(int) $r['acc']] ?? 0;
			$sp = $pspace[(int) $r['pid']] ?? 0;
			if ($sp && $sa === $sp) {
				continue;
			}
			if ($sp && isset($out[$sp])) {
				$out[$sp]['from_biz'] += (float) $r['s'];
			}
			if ($sa && $sa !== $bid && isset($out[$sa])) {
				$out[$sa]['paid'] += (float) $r['s'];
			}
		}
		$ftx = Lemomiz_FD_Database::table('fin_tx');
		$tr = (array) $wpdb->get_results(
			"SELECT account_id AS a, to_account_id AS b, COALESCE(SUM(amount),0) AS s FROM {$ftx} WHERE tx_type = 'transfer' GROUP BY account_id, to_account_id",
			ARRAY_A
		);
		foreach ($tr as $t) {
			$sa = $space[(int) $t['a']] ?? 0;
			$sb = $space[(int) $t['b']] ?? 0;
			if ($sa === $bid && isset($out[$sb])) {
				$out[$sb]['from_biz'] += (float) $t['s'];
			} elseif ($sb === $bid && isset($out[$sa])) {
				$out[$sa]['to_biz'] += (float) $t['s'];
			}
		}
		foreach ($owner as $sid => $p) {
			if (isset($out[$sid])) {
				$out[$sid]['salary'] = Lemomiz_FD_Personnel::salary_accrued($p);
			}
		}
		foreach ($out as $sid => $d) {
			$credit = $d['paid'] + $d['to_biz'];
			$received = $d['from_biz'] + $d['gw'];
			$sal_paid = min($received, $d['salary']);
			$rest = $received - $sal_paid;
			$dpaid = min($rest, $credit);
			$out[$sid]['salary_paid'] = $sal_paid;
			$out[$sid]['debt_paid'] = $dpaid;
			$out[$sid]['withdrawal'] = max(0.0, $rest - $dpaid);
			$out[$sid]['debt'] = $d['salary'] + $credit - $received;
		}
		return $out;
	}
	private static $gw_lines = null;
	public static function gateway_lines() {
		if (null === self::$gw_lines) {
			self::$gw_lines = self::gateway_inflows(true);
		}
		return self::$gw_lines;
	}
	public static function salary_timeline($p) {
		global $wpdb;
		$pid = (int) $p['id'];
		$sid = (int) ($p['space_id'] ?? 0);
		$bid = self::business_space_id();
		$mine = [];
		$biz = [];
		foreach (self::accounts() as $a) {
			if ($sid && (int) $a['space_id'] === $sid) {
				$mine[(int) $a['id']] = true;
			} elseif ((int) $a['space_id'] === $bid) {
				$biz[(int) $a['id']] = true;
			}
		}
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		$start =
			!empty($p['start_date']) && '0000-00-00' !== $p['start_date']
				? (string) $p['start_date']
				: (!empty($p['created_at'])
					? substr((string) $p['created_at'], 0, 10)
					: '');
		$months = [];
		$index = [];
		if ('' !== $start) {
			$g = explode('-', $start);
			$j = Lemomiz_FD_Jalali::gregorian_to_jalali((int) $g[0], (int) ($g[1] ?? 1), (int) ($g[2] ?? 1));
			$y = (int) $j[0];
			$m = (int) $j[1];
			$guard = 0;
			while (($y < (int) $cy || ($y === (int) $cy && $m <= (int) $cm)) && $guard++ < 360) {
				if (Lemomiz_FD_Personnel::is_employed_in($p, $y, $m)) {
					$index[$y * 100 + $m] = count($months);
					$months[] = [
						'jy' => $y,
						'jm' => $m,
						'salary' => (float) Lemomiz_FD_Personnel::salary_for($p, $y, $m),
						'direct' => 0.0,
						'auto' => 0.0,
						'due' => 0.0
					];
				}
				$m++;
				if ($m > 12) {
					$m = 1;
					$y++;
				}
			}
		}
		$pool = 0.0;
		$received = 0.0;
		$direct = 0.0;
		$t_pp = Lemomiz_FD_Database::table('personnel_payments');
		$pays = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT jalali_year, jalali_month, amount, account_id FROM {$t_pp} WHERE personnel_id = %d",
				$pid
			),
			ARRAY_A
		);
		$byk = [];
		foreach ($pays as $r) {
			if (!empty($r['account_id']) && isset($mine[(int) $r['account_id']])) {
				continue;
			}
			$k = (int) $r['jalali_year'] * 100 + (int) $r['jalali_month'];
			$byk[$k] = ($byk[$k] ?? 0) + (float) $r['amount'];
			$received += (float) $r['amount'];
		}
		foreach ($byk as $k => $amt) {
			if (isset($index[$k])) {
				$i = $index[$k];
				$use = min($amt, max(0.0, $months[$i]['salary']));
				$months[$i]['direct'] = $use;
				$direct += $use;
				$pool += $amt - $use;
			} else {
				$pool += $amt;
			}
		}
		if ($mine) {
			$t_tx = Lemomiz_FD_Database::table('fin_tx');
			$trs = (array) $wpdb->get_results(
				"SELECT account_id, to_account_id, amount FROM {$t_tx} WHERE tx_type = 'transfer'",
				ARRAY_A
			);
			foreach ($trs as $t) {
				if (isset($biz[(int) $t['account_id']]) && isset($mine[(int) $t['to_account_id']])) {
					$pool += (float) $t['amount'];
					$received += (float) $t['amount'];
				}
			}
			foreach (self::gateway_lines() as $gl) {
				if (isset($mine[(int) $gl['acc']])) {
					$pool += (float) $gl['amount'];
					$received += (float) $gl['amount'];
				}
			}
		}
		$auto = 0.0;
		$sal = 0.0;
		foreach ($months as $i => $mo) {
			$sal += $mo['salary'];
			$left = max(0.0, $mo['salary'] - $mo['direct']);
			$take = min($left, $pool);
			$pool -= $take;
			$auto += $take;
			$months[$i]['auto'] = $take;
			$months[$i]['due'] = $left - $take;
		}
		$unpaid_months = 0;
		foreach ($months as $mo) {
			if ($mo['due'] > 0.5) {
				$unpaid_months++;
			}
		}
		return [
			'months' => $months,
			'totals' => [
				'salary' => $sal,
				'direct' => $direct,
				'auto' => $auto,
				'paid' => $direct + $auto,
				'due' => max(0.0, $sal - $direct - $auto),
				'received' => $received,
				'surplus' => $pool,
				'unpaid_months' => $unpaid_months
			]
		];
	}
	public static function account_types() {
		return [
			'bank' => 'حساب بانکی',
			'cash' => 'صندوق نقدی',
			'card' => 'کارت',
			'wallet' => 'کیف پول / درگاه',
			'pocket' => 'جیب شخصی'
		];
	}
	public static function tx_types() {
		return ['deposit' => 'واریز به حساب', 'withdrawal' => 'برداشت از حساب', 'transfer' => 'انتقال بین حساب‌ها'];
	}
	public static function tx_purposes() {
		return [
			'deposit' => [
				'capital' => 'آورده‌ی شریک',
				'loan_receipt' => 'دریافت وام',
				'other_income' => 'درآمد متفرقه (خارج از فروش سایت)',
				'refund' => 'برگشت وجه / استرداد هزینه',
				'adjustment' => 'اصلاح موجودی',
				'other' => 'سایر'
			],
			'withdrawal' => ['owner_draw' => 'برداشت شریک', 'adjustment' => 'اصلاح موجودی', 'other' => 'سایر']
		];
	}
	public static function account_usage() {
		global $wpdb;
		$out = [];
		$add = function ($rows, $key) use (&$out) {
			foreach ((array) $rows as $r) {
				$a = (int) $r['a'];
				if ($a > 0) {
					$out[$a][$key] = ($out[$a][$key] ?? 0) + (int) $r['n'];
				}
			}
		};
		$t = function ($k) {
			return Lemomiz_FD_Database::table($k);
		};
		$add(
			$wpdb->get_results(
				'SELECT account_id AS a, COUNT(*) AS n FROM ' . $t('fin_tx') . ' GROUP BY account_id',
				ARRAY_A
			),
			'tx'
		);
		$add(
			$wpdb->get_results(
				'SELECT to_account_id AS a, COUNT(*) AS n FROM ' .
					$t('fin_tx') .
					" WHERE tx_type = 'transfer' GROUP BY to_account_id",
				ARRAY_A
			),
			'tx'
		);
		$add(
			$wpdb->get_results(
				'SELECT account_id AS a, COUNT(*) AS n FROM ' . $t('expenses') . ' GROUP BY account_id',
				ARRAY_A
			),
			'expenses'
		);
		$add(
			$wpdb->get_results(
				'SELECT account_id AS a, COUNT(*) AS n FROM ' . $t('personnel_payments') . ' GROUP BY account_id',
				ARRAY_A
			),
			'salary'
		);
		$add(
			$wpdb->get_results(
				'SELECT to_account_id AS a, COUNT(*) AS n FROM ' .
					$t('personnel_payments') .
					' WHERE to_account_id <> account_id OR account_id IS NULL GROUP BY to_account_id',
				ARRAY_A
			),
			'salary'
		);
		$add(
			$wpdb->get_results(
				'SELECT account_id AS a, COUNT(*) AS n FROM ' .
					$t('loan_installments') .
					" WHERE status = 'paid' GROUP BY account_id",
				ARRAY_A
			),
			'installments'
		);
		$add(
			$wpdb->get_results(
				'SELECT account_id AS a, COUNT(*) AS n FROM ' . $t('payment_models') . ' GROUP BY account_id',
				ARRAY_A
			),
			'gateways'
		);
		$add(
			$wpdb->get_results(
				'SELECT account_id AS a, COUNT(*) AS n FROM ' .
					$t('payment_receivables') .
					' WHERE ( payment_model_id = 0 OR payment_model_id IS NULL ) AND actual_paid_amount IS NOT NULL GROUP BY account_id',
				ARRAY_A
			),
			'receipts'
		);
		return $out;
	}
	public static function move_account($account_id, $to_space) {
		global $wpdb;
		$account_id = (int) $account_id;
		$to_space = (int) $to_space;
		$acc = null;
		foreach (self::accounts() as $a) {
			if ((int) $a['id'] === $account_id) {
				$acc = $a;
				break;
			}
		}
		if (!$acc) {
			return 'حساب پیدا نشد.';
		}
		$spaces = [];
		foreach (self::spaces() as $sp) {
			$spaces[(int) $sp['id']] = $sp;
		}
		if (!isset($spaces[$to_space])) {
			return 'مقصد انتقال پیدا نشد.';
		}
		$from = (int) $acc['space_id'];
		if ($from === $to_space) {
			return 'حساب همین حالا در این فضا است.';
		}
		$bid = self::business_space_id();
		if ($from === $bid) {
			$left = 0;
			foreach (self::accounts(true) as $a) {
				if ((int) $a['space_id'] === $bid && (int) $a['id'] !== $account_id) {
					$left++;
				}
			}
			if (0 === $left) {
				return 'این تنها حساب فعال کسب‌وکار است؛ اول یک حساب دیگر برای کسب‌وکار بسازید.';
			}
		}
		$ok = $wpdb->update(
			Lemomiz_FD_Database::table('fin_accounts'),
			['space_id' => $to_space, 'updated_at' => current_time('mysql')],
			['id' => $account_id],
			['%d', '%s'],
			['%d']
		);
		if (false === $ok) {
			return 'ذخیره‌ی انتقال انجام نشد.';
		}
		self::relink_people($account_id, $to_space);
		if (class_exists('Lemomiz_FD_Calculator')) {
			Lemomiz_FD_Calculator::flush_all_cache();
		}
		return true;
	}
	public static function relink_people($account_id, $to_space) {
		global $wpdb;
		$pt = Lemomiz_FD_Database::table('personnel');
		$active = self::accounts(true);
		foreach (Lemomiz_FD_Personnel::all() as $p) {
			$psid = (int) ($p['space_id'] ?? 0);
			if ((int) $p['account_id'] === (int) $account_id && $psid !== (int) $to_space) {
				$new = null;
				foreach ($active as $a) {
					if ((int) $a['space_id'] === $psid && (int) $a['id'] !== (int) $account_id) {
						$new = (int) $a['id'];
						break;
					}
				}
				$wpdb->update($pt, ['account_id' => $new], ['id' => (int) $p['id']]);
			} elseif ($psid && $psid === (int) $to_space && empty($p['account_id'])) {
				$wpdb->update($pt, ['account_id' => (int) $account_id], ['id' => (int) $p['id']]);
			}
		}
		Lemomiz_FD_Personnel::flush();
	}
	public static function tx_purpose_link($purpose) {
		if (in_array($purpose, ['capital', 'owner_draw'], true)) {
			return 'person';
		}
		return 'loan_receipt' === $purpose ? 'loan' : '';
	}
	public static function tx_purpose_label($tx_type, $purpose) {
		$all = self::tx_purposes();
		return (string) ($all[$tx_type][$purpose] ?? '');
	}
	public static function spaces($active_only = false) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('fin_spaces');
		$sql = "SELECT * FROM {$t}" . ($active_only ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order ASC, id ASC';
		return (array) $wpdb->get_results($sql, ARRAY_A);
	}
	public static function accounts($active_only = false) {
		global $wpdb;
		$t = Lemomiz_FD_Database::table('fin_accounts');
		$sql = "SELECT * FROM {$t}" . ($active_only ? ' WHERE is_active = 1' : '') . ' ORDER BY space_id ASC, id ASC';
		return (array) $wpdb->get_results($sql, ARRAY_A);
	}
	/** Account id => [name, owner, space] where owner is the name of the account's space (person or business). */
	public static function account_parts($active_only = true) {
		$spaces = [];
		foreach (self::spaces() as $sp) {
			$spaces[(int) $sp['id']] = $sp['name'];
		}
		$out = [];
		foreach (self::accounts($active_only) as $a) {
			$out[(int) $a['id']] = [
				'name' => (string) $a['name'],
				'owner' => (string) ($spaces[(int) $a['space_id']] ?? ''),
				'space' => (int) $a['space_id']
			];
		}
		return $out;
	}
	/** Plain-text labels for places that cannot show a tag: "name (owner)". */
	public static function accounts_for_select($active_only = true) {
		$out = [];
		foreach (self::account_parts($active_only) as $id => $p) {
			$out[$id] = $p['name'] . ('' !== $p['owner'] ? ' (' . $p['owner'] . ')' : '');
		}
		return $out;
	}
	/** Account name followed by its owner as a tag, escaped for HTML. */
	public static function account_html($id, $empty = '-') {
		static $map = null;
		if (null === $map) {
			$map = self::account_parts(false);
		}
		$id = (int) $id;
		if (!$id || !isset($map[$id])) {
			return '<span class="lmz-muted">' . esc_html($empty) . '</span>';
		}
		return Lemomiz_FD_UI::account_tag($map[$id]['name'], $map[$id]['owner']);
	}
	/**
	 * <option>s grouped by owner (one <optgroup> per person or business).
	 * $extra(id, parts) may return more attributes for an option.
	 */
	public static function account_options($parts, $selected = 0, $extra = null) {
		$groups = [];
		foreach ($parts as $id => $p) {
			$groups[$p['owner']][$id] = $p;
		}
		$h = '';
		foreach ($groups as $owner => $items) {
			$h .= '' !== $owner ? '<optgroup label="' . esc_attr($owner) . '">' : '';
			foreach ($items as $id => $p) {
				$h .=
					'<option value="' .
					esc_attr($id) .
					'"' .
					selected((int) $selected, (int) $id, false) .
					($extra ? call_user_func($extra, $id, $p) : '') .
					'>' .
					esc_html($p['name']) .
					'</option>';
			}
			$h .= '' !== $owner ? '</optgroup>' : '';
		}
		return $h;
	}
	public static function account_label($id) {
		static $map = null;
		if (null === $map) {
			$map = self::accounts_for_select(false);
		}
		return isset($map[(int) $id]) ? $map[(int) $id] : '';
	}
	private static function sum_by($table, $acc_col, $amount_col, $where = '1=1') {
		global $wpdb;
		$t = Lemomiz_FD_Database::table($table);
		$rows = $wpdb->get_results(
			"SELECT {$acc_col} AS acc, COALESCE(SUM({$amount_col}),0) AS s FROM {$t} WHERE {$acc_col} IS NOT NULL AND {$acc_col} > 0 AND {$where} GROUP BY {$acc_col}",
			ARRAY_A
		);
		$out = [];
		foreach ((array) $rows as $r) {
			$out[(int) $r['acc']] = (float) $r['s'];
		}
		return $out;
	}
	public static function balances() {
		global $wpdb;
		$dep = self::sum_by('fin_tx', 'account_id', 'amount', "tx_type = 'deposit'");
		$wd = self::sum_by('fin_tx', 'account_id', 'amount', "tx_type = 'withdrawal'");
		$tout = self::sum_by('fin_tx', 'account_id', 'amount', "tx_type = 'transfer'");
		$tin = self::sum_by('fin_tx', 'to_account_id', 'amount', "tx_type = 'transfer'");
		$exp = self::sum_by('expenses', 'account_id', 'amount', 'is_realized = 1');
		$pay = self::sum_by('personnel_payments', 'account_id', 'amount');
		$pin = self::sum_by('personnel_payments', 'to_account_id', 'amount');
		$ins = self::sum_by('loan_installments', 'account_id', 'paid_amount', "status = 'paid'");
		$set = self::gateway_inflows();
		$out = [];
		foreach (self::accounts() as $a) {
			$id = (int) $a['id'];
			$in = ($dep[$id] ?? 0) + ($tin[$id] ?? 0) + ($set[$id] ?? 0) + ($pin[$id] ?? 0);
			$o = ($wd[$id] ?? 0) + ($tout[$id] ?? 0) + ($exp[$id] ?? 0) + ($pay[$id] ?? 0) + ($ins[$id] ?? 0);
			$op = (float) $a['opening_balance'];
			$out[$id] = ['opening' => $op, 'in' => $in, 'out' => $o, 'balance' => $op + $in - $o];
		}
		return $out;
	}
	public static function ledger($account_id, $limit = 150) {
		global $wpdb;
		$aid = (int) $account_id;
		$rows = [];
		$types = self::tx_types();
		$ftx = Lemomiz_FD_Database::table('fin_tx');
		$tx = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$ftx} WHERE account_id = %d OR to_account_id = %d ORDER BY tx_date DESC, id DESC LIMIT %d",
				$aid,
				$aid,
				$limit
			),
			ARRAY_A
		);
		foreach ((array) $tx as $r) {
			$incoming =
				'deposit' === $r['tx_type'] || ('transfer' === $r['tx_type'] && (int) $r['to_account_id'] === $aid);
			$title = $r['title'] ? $r['title'] : $types[$r['tx_type']] ?? $r['tx_type'];
			if ('transfer' === $r['tx_type']) {
				$other = $incoming ? (int) $r['account_id'] : (int) $r['to_account_id'];
				$title .= ($incoming ? '، از ' : '، به ') . self::account_label($other);
			}
			$rows[] = [
				'date' => $r['tx_date'],
				'kind' => $types[$r['tx_type']] ?? $r['tx_type'],
				'title' => $title,
				'in' => $incoming ? (float) $r['amount'] : 0.0,
				'out' => $incoming ? 0.0 : (float) $r['amount'],
				'tx_id' => (int) $r['id'],
				'json' => $r
			];
		}
		$ex = Lemomiz_FD_Database::table('expenses');
		$cats = Lemomiz_FD_Calculator::expense_categories();
		$er = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT expense_date, category, amount, description FROM {$ex} WHERE account_id = %d AND is_realized = 1 ORDER BY expense_date DESC LIMIT %d",
				$aid,
				$limit
			),
			ARRAY_A
		);
		foreach ((array) $er as $r) {
			$rows[] = [
				'date' => $r['expense_date'],
				'kind' => 'هزینه',
				'title' =>
					($r['description'] ? $r['description'] . '، ' : '') . ($cats[$r['category']] ?? $r['category']),
				'in' => 0.0,
				'out' => (float) $r['amount'],
				'tx_id' => 0
			];
		}
		$pp = Lemomiz_FD_Database::table('personnel_payments');
		$pe = Lemomiz_FD_Database::table('personnel');
		$pr = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.pay_date, p.amount, p.jalali_year, p.jalali_month, p.account_id, p.to_account_id, e.full_name FROM {$pp} p LEFT JOIN {$pe} e ON e.id = p.personnel_id WHERE p.account_id = %d OR p.to_account_id = %d ORDER BY p.pay_date DESC LIMIT %d",
				$aid,
				$aid,
				$limit
			),
			ARRAY_A
		);
		foreach ((array) $pr as $r) {
			$incoming = (int) $r['to_account_id'] === $aid && (int) $r['account_id'] !== $aid;
			$rows[] = [
				'date' => $r['pay_date'],
				'kind' => $incoming ? 'دریافت حقوق' : 'حقوق پرسنل',
				'title' =>
					(string) $r['full_name'] .
					'، ' .
					Lemomiz_FD_Jalali::$months[max(1, min(12, (int) $r['jalali_month']))] .
					' ' .
					Lemomiz_FD_Jalali::to_persian_digits($r['jalali_year']),
				'in' => $incoming ? (float) $r['amount'] : 0.0,
				'out' => $incoming ? 0.0 : (float) $r['amount'],
				'tx_id' => 0
			];
		}
		$li = Lemomiz_FD_Database::table('loan_installments');
		$lo = Lemomiz_FD_Database::table('loans');
		$lr = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT i.paid_date, i.paid_amount, i.installment_no, l.lender_name, l.loan_type FROM {$li} i LEFT JOIN {$lo} l ON l.id = i.loan_id WHERE i.account_id = %d AND i.status = 'paid' ORDER BY i.paid_date DESC LIMIT %d",
				$aid,
				$limit
			),
			ARRAY_A
		);
		foreach ((array) $lr as $r) {
			$rows[] = [
				'date' => $r['paid_date'],
				'kind' => 'قسط',
				'title' =>
					trim((string) ($r['lender_name'] ? $r['lender_name'] : $r['loan_type'])) .
					'، قسط ' .
					Lemomiz_FD_Jalali::to_persian_digits($r['installment_no']),
				'in' => 0.0,
				'out' => (float) $r['paid_amount'],
				'tx_id' => 0
			];
		}
		foreach (self::gateway_inflows(true) as $gl) {
			if ((int) $gl['acc'] === $aid) {
				$rows[] = [
					'date' => $gl['date'],
					'kind' => $gl['kind'],
					'title' => $gl['title'],
					'in' => (float) $gl['amount'],
					'out' => 0.0,
					'tx_id' => 0
				];
			}
		}
		usort($rows, function ($a, $b) {
			return strcmp((string) $b['date'], (string) $a['date']);
		});
		return array_slice($rows, 0, $limit);
	}
	public static function seed_defaults() {
		global $wpdb;
		$ts = Lemomiz_FD_Database::table('fin_spaces');
		$ta = Lemomiz_FD_Database::table('fin_accounts');
		if ((int) $wpdb->get_var("SELECT COUNT(*) FROM {$ts}") > 0) {
			return;
		}
		$now = current_time('mysql');
		$wpdb->insert($ts, [
			'name' => 'کسب‌وکار',
			'space_type' => 'business',
			'sort_order' => 1,
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now
		]);
		$sid = (int) $wpdb->insert_id;
		$opening = (float) Lemomiz_FD_Settings::get('cash_balance', 0);
		foreach ([['حساب جاری کسب‌وکار', 'bank', $opening], ['صندوق نقدی', 'cash', 0]] as $a) {
			$wpdb->insert($ta, [
				'space_id' => $sid,
				'name' => $a[0],
				'account_type' => $a[1],
				'opening_balance' => $a[2],
				'is_active' => 1,
				'created_at' => $now,
				'updated_at' => $now
			]);
		}
	}
}
