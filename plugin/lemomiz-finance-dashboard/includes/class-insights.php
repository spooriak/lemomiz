<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Insights {
	public static function shift($jy, $jm, $delta) {
		$i = (int) $jy * 12 + ((int) $jm - 1) + (int) $delta;
		return [intdiv($i, 12), ($i % 12) + 1];
	}
	public static function months_back($jy, $jm, $n) {
		$out = [];
		for ($k = $n - 1; $k >= 0; $k--) {
			$out[] = self::shift($jy, $jm, -$k);
		}
		return $out;
	}
	public static function month_numbers($jy, $jm) {
		$r = Lemomiz_FD_Calculator::monthly_report($jy, $jm);
		$exp = isset($r['expenses_all'])
			? (float) $r['expenses_all']
			: (float) $r['direct_costs'] + (float) $r['operating_costs'];
		$cost = $exp + (float) $r['personnel_salaries'] + (float) $r['loan_repay'];
		$rev = (float) $r['revenue'];
		$prof = isset($r['month_profit']) ? (float) $r['month_profit'] : $rev - $cost;
		return [
			'jy' => (int) $jy,
			'jm' => (int) $jm,
			'label' =>
				Lemomiz_FD_Jalali::$months[(int) $jm] .
				' ' .
				Lemomiz_FD_Jalali::to_persian_digits(substr((string) $jy, -2)),
			'revenue' => $rev,
			'expense' => $exp,
			'cost' => $cost,
			'profit' => $prof,
			'orders' => (int) $r['order_count'],
			'aov' => (int) $r['order_count'] > 0 ? $rev / (int) $r['order_count'] : 0.0,
			'margin' => $rev > 0 ? ($prof / $rev) * 100 : null,
			'report' => $r
		];
	}
	public static function delta($now, $before) {
		$before = (float) $before;
		if (abs($before) < 0.5) {
			return null;
		}
		return (((float) $now - $before) / abs($before)) * 100;
	}
	private static function gday($ymd, $days) {
		return gmdate('Y-m-d', strtotime($ymd . ' ' . ($days >= 0 ? '+' : '') . (int) $days . ' days'));
	}
	public static function daily($end, $n) {
		global $wpdb;
		$start = self::gday($end, -($n - 1));
		$days = [];
		for ($i = 0; $i < $n; $i++) {
			$d = self::gday($start, $i);
			$days[$d] = ['revenue' => 0.0, 'expense' => 0.0, 'orders' => 0];
		}
		$sales = Lemomiz_FD_WooCommerce_Reader::get_range_sales($start, $end);
		foreach ((array) $sales['orders'] as $o) {
			$d = substr((string) $o['date'], 0, 10);
			if (isset($days[$d])) {
				$days[$d]['revenue'] += (float) $o['total'];
				$days[$d]['orders']++;
			}
		}
		$q = [
			[Lemomiz_FD_Database::table('expenses'), 'expense_date', 'amount', 'is_realized = 1'],
			[Lemomiz_FD_Database::table('personnel_payments'), 'pay_date', 'amount', '1=1'],
			[Lemomiz_FD_Database::table('loan_installments'), 'paid_date', 'paid_amount', "status = 'paid'"]
		];
		foreach ($q as $t) {
			$rows = (array) $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DATE({$t[1]}) AS d, COALESCE(SUM({$t[2]}),0) AS s FROM {$t[0]} WHERE {$t[1]} BETWEEN %s AND %s AND {$t[3]} GROUP BY DATE({$t[1]})",
					$start,
					$end
				),
				ARRAY_A
			);
			foreach ($rows as $r) {
				$d = substr((string) ($r['d'] ?? ''), 0, 10);
				if (isset($days[$d])) {
					$days[$d]['expense'] += (float) $r['s'];
				}
			}
		}
		return $days;
	}
	public static function order_status($jy, $jm) {
		$groups = [
			'new' => ['سفارش جدید', '#4f46e5'],
			'processing' => ['در حال پردازش', '#0284c7'],
			'ready' => ['آماده ارسال', '#14b8a6'],
			'shipped' => ['ارسال شده', '#7c3aed'],
			'completed' => ['تکمیل شده', '#16a34a'],
			'cancelled' => ['لغو شده', '#8a8fa8'],
			'refunded' => ['مرجوعی', '#dc2626']
		];
		$out = [];
		foreach ($groups as $k => $g) {
			$out[$k] = ['label' => $g[0], 'color' => $g[1], 'count' => 0];
		}
		if (!Lemomiz_FD_WooCommerce_Reader::is_active() || !function_exists('wc_get_order_statuses')) {
			return $out;
		}
		$key = Lemomiz_FD_Calculator::CACHE_PREFIX . 'ostat_' . (int) $jy . '_' . (int) $jm;
		$cached = get_transient($key);
		if (is_array($cached)) {
			return $cached;
		}
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$span = substr($range['start'], 0, 10) . '...' . substr($range['end'], 0, 10);
		foreach (array_keys((array) wc_get_order_statuses()) as $wc_status) {
			$slug = 0 === strpos($wc_status, 'wc-') ? substr($wc_status, 3) : $wc_status;
			if (in_array($slug, ['checkout-draft', 'trash'], true)) {
				continue;
			}
			$res = wc_get_orders([
				'type' => 'shop_order',
				'status' => [$slug],
				'date_created' => $span,
				'limit' => 1,
				'paginate' => true,
				'return' => 'ids'
			]);
			$n = is_object($res) && isset($res->total) ? (int) $res->total : 0;
			if (!$n) {
				continue;
			}
			$out[self::status_group($slug)]['count'] += $n;
		}
		set_transient($key, $out, 10 * MINUTE_IN_SECONDS);
		return $out;
	}
	public static function status_group($slug) {
		$s = strtolower((string) $slug);
		if (in_array($s, ['pending', 'on-hold'], true)) {
			return 'new';
		}
		if ('processing' === $s) {
			return 'processing';
		}
		if (in_array($s, ['cancelled', 'failed'], true)) {
			return 'cancelled';
		}
		if ('refunded' === $s || false !== strpos($s, 'return') || false !== strpos($s, 'refund')) {
			return 'refunded';
		}
		if (false !== strpos($s, 'ready') || false !== strpos($s, 'pack')) {
			return 'ready';
		}
		if (
			false !== strpos($s, 'deliver') ||
			false !== strpos($s, 'ship') ||
			false !== strpos($s, 'post') ||
			false !== strpos($s, 'tipax') ||
			false !== strpos($s, 'courier')
		) {
			return 'shipped';
		}
		return 'completed';
	}
	public static function upcoming($days = 30) {
		global $wpdb;
		$today = current_time('Y-m-d');
		$until = self::gday($today, $days);
		$li = Lemomiz_FD_Database::table('loan_installments');
		$lo = Lemomiz_FD_Database::table('loans');
		$ex = Lemomiz_FD_Database::table('expenses');
		$items = [];
		$inst = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT i.id, i.due_date, i.amount, i.installment_no, l.lender_name, l.loan_type FROM {$li} i INNER JOIN {$lo} l ON l.id = i.loan_id WHERE i.status <> 'paid' AND i.due_date <= %s ORDER BY i.due_date ASC LIMIT 60",
				$until
			),
			ARRAY_A
		);
		foreach ($inst as $r) {
			$items[] = [
				'kind' => 'installment',
				'date' => $r['due_date'],
				'amount' => (float) $r['amount'],
				'title' =>
					($r['lender_name'] ? $r['lender_name'] : ($r['loan_type'] ? $r['loan_type'] : 'تعهد')) .
					'، قسط ' .
					Lemomiz_FD_Jalali::to_persian_digits($r['installment_no']),
				'url' => Lemomiz_FD_Admin_App::view_url('loans') . '#lmz-inst-' . (int) $r['id']
			];
		}
		$pend = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, expense_date, amount, description, paid_to FROM {$ex} WHERE is_realized = 0 AND expense_date <= %s ORDER BY expense_date ASC LIMIT 40",
				$until
			),
			ARRAY_A
		);
		foreach ($pend as $r) {
			$items[] = [
				'kind' => 'expense',
				'date' => $r['expense_date'],
				'amount' => (float) $r['amount'],
				'title' => $r['description']
					? $r['description']
					: ($r['paid_to']
						? $r['paid_to']
						: 'هزینه‌ی در انتظار'),
				'url' => Lemomiz_FD_Admin_App::view_url('expenses') . '#lmz-exp-' . (int) $r['id']
			];
		}
		usort($items, function ($a, $b) {
			return strcmp((string) $a['date'], (string) $b['date']);
		});
		$sum = [
			'overdue' => ['n' => 0, 'amount' => 0.0],
			'week' => ['n' => 0, 'amount' => 0.0],
			'month' => ['n' => 0, 'amount' => 0.0],
			'inst30' => ['n' => 0, 'amount' => 0.0]
		];
		$week = self::gday($today, 7);
		foreach ($items as $i => $it) {
			$d = substr((string) $it['date'], 0, 10);
			if ($d < $today) {
				$items[$i]['state'] = 'overdue';
				$sum['overdue']['n']++;
				$sum['overdue']['amount'] += $it['amount'];
			} elseif ($d <= $week) {
				$items[$i]['state'] = 'soon';
				$sum['week']['n']++;
				$sum['week']['amount'] += $it['amount'];
			} else {
				$items[$i]['state'] = 'later';
			}
			if ($d >= $today) {
				$sum['month']['n']++;
				$sum['month']['amount'] += $it['amount'];
				if ('installment' === $it['kind']) {
					$sum['inst30']['n']++;
					$sum['inst30']['amount'] += $it['amount'];
				}
			}
		}
		return ['items' => $items, 'sum' => $sum];
	}
	public static function products($report) {
		global $wpdb;
		$sales = Lemomiz_FD_WooCommerce_Reader::get_month_sales((int) $report['jy'], (int) $report['jm']);
		$qty = (array) $sales['product_qty'];
		$rev = (array) $sales['product_rev'];
		if (empty($qty)) {
			return ['top' => [], 'profit' => [], 'low' => []];
		}
		$t = Lemomiz_FD_Database::table('product_costs');
		$rows = (array) $wpdb->get_results(
			"SELECT woo_product_id, parent_product_id, material_cost, production_cost, packaging_cost, shipping_cost FROM {$t}",
			ARRAY_A
		);
		$own = [];
		$avg = [];
		foreach ($rows as $c) {
			$u =
				(float) $c['material_cost'] +
				(float) $c['production_cost'] +
				(float) $c['packaging_cost'] +
				(float) $c['shipping_cost'];
			$own[(int) $c['woo_product_id']] = $u;
			$pp = (int) $c['parent_product_id'];
			if ($pp && $pp !== (int) $c['woo_product_id']) {
				$avg[$pp][] = $u;
			}
		}
		$list = [];
		foreach ($qty as $pid => $q) {
			$pid = (int) $pid;
			$unit = isset($own[$pid])
				? $own[$pid]
				: (!empty($avg[$pid])
					? array_sum($avg[$pid]) / count($avg[$pid])
					: null);
			$r = (float) ($rev[$pid] ?? 0);
			$p = null === $unit ? null : $r - $unit * (float) $q;
			$list[] = [
				'id' => $pid,
				'name' => Lemomiz_FD_WooCommerce_Reader::product_name($pid),
				'qty' => (int) $q,
				'rev' => $r,
				'profit' => $p,
				'margin' => null !== $p && $r > 0 ? ($p / $r) * 100 : null
			];
		}
		$top = $list;
		usort($top, function ($a, $b) {
			return $b['qty'] <=> $a['qty'] ?: $b['rev'] <=> $a['rev'];
		});
		$prof = array_values(
			array_filter($list, function ($x) {
				return null !== $x['profit'];
			})
		);
		usort($prof, function ($a, $b) {
			return $b['profit'] <=> $a['profit'];
		});
		$low = $list;
		usort($low, function ($a, $b) {
			return $a['qty'] <=> $b['qty'] ?: $a['rev'] <=> $b['rev'];
		});
		return [
			'top' => array_slice($top, 0, 5),
			'profit' => array_slice($prof, 0, 5),
			'low' => array_slice($low, 0, 5)
		];
	}
	public static function business_cash() {
		$bid = Lemomiz_FD_Finspace::business_space_id();
		$bal = Lemomiz_FD_Finspace::balances();
		$sum = 0.0;
		foreach (Lemomiz_FD_Finspace::accounts() as $a) {
			if ((int) $a['space_id'] === (int) $bid && (int) $a['is_active']) {
				$sum += (float) ($bal[(int) $a['id']]['balance'] ?? 0);
			}
		}
		return $sum;
	}
	public static function dashboard($jy, $jm) {
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		$is_now = (int) $jy === (int) $cy && (int) $jm === (int) $cm;
		$hist = [];
		foreach (self::months_back($jy, $jm, 12) as $ym) {
			$hist[] = self::month_numbers($ym[0], $ym[1]);
		}
		$now = $hist[11];
		$prev = $hist[10];
		$r = $now['report'];
		$spark = function ($key) use ($hist) {
			return array_map(function ($h) use ($key) {
				return null === $h[$key] ? 0 : round((float) $h[$key], 1);
			}, array_slice($hist, -6));
		};
		$py = Lemomiz_FD_Calculator::payments_year($jy);
		$cash_in = (float) $r['cash_receipt'];
		$out_exp = (float) $py['m_exp'][(int) $jm];
		$out_sal = (float) $py['m_sal'][(int) $jm];
		$out_inst = (float) $py['m_inst_paid'][(int) $jm];
		$cash_out = $out_exp + $out_sal + $out_inst;
		$net = $cash_in - $cash_out;
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$anchor = min(current_time('Y-m-d'), substr($range['end'], 0, 10));
		$daily = self::daily($anchor, 30);
		$d_lbl = [];
		$d_rev = [];
		$d_exp = [];
		foreach ($daily as $d => $v) {
			$j = Lemomiz_FD_Jalali::gregorian_to_jalali(
				(int) substr($d, 0, 4),
				(int) substr($d, 5, 2),
				(int) substr($d, 8, 2)
			);
			$d_lbl[] =
				Lemomiz_FD_Jalali::to_persian_digits((int) $j[2]) . ' ' . Lemomiz_FD_Jalali::$months[(int) $j[1]];
			$d_rev[] = round($v['revenue']);
			$d_exp[] = round($v['expense']);
		}
		$series = function ($lbl, $rev, $exp, $prof = null) {
			$prof =
				null === $prof
					? array_map(
						function ($a, $b) {
							return $a - $b;
						},
						$rev,
						$exp
					)
					: $prof;
			return [
				'labels' => array_values($lbl),
				'revenue' => array_values($rev),
				'expense' => array_values($exp),
				'profit' => array_values($prof)
			];
		};
		$m_lbl = array_column($hist, 'label');
		$m_rev = array_map('round', array_column($hist, 'revenue'));
		$m_cost = array_map('round', array_column($hist, 'cost'));
		$m_prof = array_map('round', array_column($hist, 'profit'));
		$ranges = [
			'7d' => $series(array_slice($d_lbl, -7), array_slice($d_rev, -7), array_slice($d_exp, -7)),
			'30d' => $series($d_lbl, $d_rev, $d_exp),
			'3m' => $series(
				array_slice($m_lbl, -3),
				array_slice($m_rev, -3),
				array_slice($m_cost, -3),
				array_slice($m_prof, -3)
			),
			'6m' => $series(
				array_slice($m_lbl, -6),
				array_slice($m_rev, -6),
				array_slice($m_cost, -6),
				array_slice($m_prof, -6)
			),
			'12m' => $series($m_lbl, $m_rev, $m_cost, $m_prof)
		];
		$last7 = array_sum(array_slice($d_rev, -7));
		$prev7 = array_sum(array_slice($d_rev, -14, 7));
		$overdue_rcv = class_exists('Lemomiz_FD_Gateway') ? (float) Lemomiz_FD_Gateway::overdue_receivables() : 0.0;
		$future_rcv = (float) $r['future_receivables'];
		$up = self::upcoming(30);
		$sal_due = 0.0;
		foreach (Lemomiz_FD_Personnel::all(true) as $p) {
			$tl = Lemomiz_FD_Finspace::salary_timeline($p);
			$sal_due += (float) $tl['totals']['due'];
		}
		$debts = (float) $r['debts'];
		$g = $r['growth_pct'];
		$mg = $now['margin'];
		$score = [];
		$score['growth'] = null === $g ? 10 : ($g >= 10 ? 20 : ($g >= 0 ? 14 : ($g >= -10 ? 8 : 3)));
		$score['profit'] = null === $mg ? 8 : ($mg >= 25 ? 20 : ($mg >= 10 ? 15 : ($mg >= 0 ? 9 : 2)));
		$score['cash'] =
			$cash_in + $cash_out < 1
				? 10
				: ($net >= 0
					? 20
					: max(2, (int) round(20 + (20 * $net) / max(1, $cash_out))));
		$rcv_all = $overdue_rcv + $future_rcv;
		$od_share = $rcv_all > 0 ? $overdue_rcv / $rcv_all : 0;
		$score['rcv'] = $od_share <= 0.001 ? 20 : ($od_share < 0.1 ? 15 : ($od_share < 0.25 ? 9 : 4));
		$avg_rev = max(1, array_sum(array_slice(array_column($hist, 'revenue'), -3)) / 3);
		$ratio = $debts / $avg_rev;
		$score['debt'] =
			($ratio < 0.5 ? 20 : ($ratio < 1 ? 15 : ($ratio < 2 ? 9 : 4))) - ($up['sum']['overdue']['n'] > 0 ? 4 : 0);
		$score['debt'] = max(0, $score['debt']);
		$total = (int) array_sum($score);
		$health_label = $total >= 80 ? 'عالی' : ($total >= 65 ? 'خوب' : ($total >= 45 ? 'متوسط' : 'نیاز به توجه'));
		$alerts = [];
		$push = function ($level, $text, $url = '') use (&$alerts) {
			$alerts[] = ['level' => $level, 'text' => $text, 'url' => $url];
		};
		$fa = ['Lemomiz_FD_Jalali', 'to_persian_digits'];
		$pct = function ($v) use ($fa) {
			return call_user_func($fa, number_format(abs($v), abs($v) < 10 ? 1 : 0)) . '٪';
		};
		if ($up['sum']['overdue']['n'] > 0) {
			$push(
				'critical',
				call_user_func($fa, $up['sum']['overdue']['n']) .
					' پرداخت سررسید گذشته به مبلغ ' .
					Lemomiz_FD_UI::millions_label($up['sum']['overdue']['amount']) .
					' مانده است.',
				Lemomiz_FD_Admin_App::view_url('loans')
			);
		}
		if ($overdue_rcv > 0.5) {
			$push(
				'critical',
				Lemomiz_FD_UI::millions_label($overdue_rcv) . ' مطالبه‌ی سررسید گذشته از درگاه‌ها وصول نشده است.',
				Lemomiz_FD_Admin_App::view_url('gateways')
			);
		}
		if ($net < 0 && $cash_out > 0) {
			$push(
				'warning',
				'جریان نقدی این ماه منفی است (' . Lemomiz_FD_UI::millions_label(abs($net)) . ' خروجی بیشتر از ورودی).',
				Lemomiz_FD_Admin_App::view_url('expenses', $jy, $jm)
			);
		}
		$exp_d = self::delta($now['expense'], $prev['expense']);
		if (null !== $exp_d && $exp_d >= 15) {
			$push(
				'warning',
				'هزینه‌های این ماه ' . $pct($exp_d) . ' بیشتر از ماه قبل است.',
				Lemomiz_FD_Admin_App::view_url('expenses', $jy, $jm)
			);
		}
		$s7 = self::delta($last7, $prev7);
		if ($is_now && null !== $s7 && $s7 <= -10) {
			$push(
				'warning',
				'فروش ۷ روز اخیر ' . $pct($s7) . ' کمتر از ۷ روز قبل از آن است.',
				Lemomiz_FD_Admin_App::view_url('sales', $jy, $jm)
			);
		}
		if ($up['sum']['week']['n'] > 0) {
			$push(
				'info',
				call_user_func($fa, $up['sum']['week']['n']) .
					' پرداخت تا ۷ روز آینده سررسید می‌شود (' .
					Lemomiz_FD_UI::millions_label($up['sum']['week']['amount']) .
					').',
				Lemomiz_FD_Admin_App::view_url('loans')
			);
		}
		$m3 = array_filter(array_column(array_slice($hist, 8, 3), 'margin'), function ($v) {
			return null !== $v;
		});
		if (null !== $mg && $m3) {
			$avg_m = array_sum($m3) / count($m3);
			if ($mg < $avg_m - 5) {
				$push(
					'warning',
					'حاشیه سود (' . $pct($mg) . ') از میانگین سه ماه قبل (' . $pct($avg_m) . ') پایین‌تر است.',
					Lemomiz_FD_Admin_App::view_url('report', $jy, $jm)
				);
			} elseif ($mg > $avg_m + 5) {
				$push(
					'positive',
					'حاشیه سود (' . $pct($mg) . ') از میانگین سه ماه قبل بهتر است.',
					Lemomiz_FD_Admin_App::view_url('report', $jy, $jm)
				);
			}
		}
		$low_stock = (array) $r['low_stock'];
		if ($low_stock) {
			$push(
				'warning',
				call_user_func($fa, count($low_stock)) . ' محصول به حداقل موجودی رسیده است.',
				Lemomiz_FD_Admin_App::view_url('products')
			);
		}
		if ($sal_due > 0.5) {
			$push(
				'info',
				Lemomiz_FD_UI::millions_label($sal_due) . ' حقوق پرداخت‌نشده‌ی اعضا باقی است.',
				Lemomiz_FD_Admin_App::view_url('finspace')
			);
		}
		if (null !== $g && $g >= 10) {
			$push(
				'positive',
				'فروش ماه ' . $pct($g) . ' نسبت به ماه قبل رشد کرده است.',
				Lemomiz_FD_Admin_App::view_url('sales', $jy, $jm)
			);
		}
		$order = ['critical' => 0, 'warning' => 1, 'info' => 2, 'positive' => 3];
		usort($alerts, function ($a, $b) use ($order) {
			return $order[$a['level']] <=> $order[$b['level']];
		});
		$cash_now = self::business_cash();
		return [
			'jy' => (int) $jy,
			'jm' => (int) $jm,
			'is_now' => $is_now,
			'label' => $r['month_label'],
			'report' => $r,
			'now' => $now,
			'prev' => $prev,
			'kpis' => [
				'revenue' => [
					'value' => $now['revenue'],
					'delta' => self::delta($now['revenue'], $prev['revenue']),
					'spark' => $spark('revenue'),
					'prev' => $prev['revenue']
				],
				'profit' => [
					'value' => $now['profit'],
					'delta' => self::delta($now['profit'], $prev['profit']),
					'spark' => $spark('profit'),
					'prev' => $prev['profit']
				],
				'orders' => [
					'value' => $now['orders'],
					'delta' => self::delta($now['orders'], $prev['orders']),
					'spark' => $spark('orders'),
					'prev' => $prev['orders']
				],
				'margin' => [
					'value' => $now['margin'],
					'delta' =>
						null !== $now['margin'] && null !== $prev['margin'] ? $now['margin'] - $prev['margin'] : null,
					'spark' => $spark('margin'),
					'prev' => $prev['margin']
				],
				'aov' => [
					'value' => $now['aov'],
					'delta' => self::delta($now['aov'], $prev['aov']),
					'spark' => $spark('aov'),
					'prev' => $prev['aov']
				],
				'cash' => ['value' => $cash_now, 'delta' => null, 'spark' => [], 'net' => $net]
			],
			'ranges' => $ranges,
			'cashflow' => [
				'in' => $cash_in,
				'out' => $cash_out,
				'net' => $net,
				'parts' => ['expense' => $out_exp, 'salary' => $out_sal, 'installment' => $out_inst]
			],
			'liab' => [
				'receivables' => $rcv_all,
				'overdue_rcv' => $overdue_rcv,
				'debts' => $debts,
				'inst_month' => (float) $r['loan_repay'],
				'inst_unpaid' => (float) $r['loan_unpaid'],
				'next30' => $up['sum']['month']['amount'],
				'salary_due' => $sal_due
			],
			'upcoming' => $up,
			'orders' => self::order_status($jy, $jm),
			'alerts' => $alerts,
			'products' => self::products($r),
			'stock' => array_slice($low_stock, 0, 6),
			'stock_n' => count($low_stock),
			'growth' => [
				'pct' => $g,
				'prev' => (float) $r['prev_revenue'],
				'now' => (float) $r['revenue'],
				'last7' => $last7,
				'prev7' => $prev7
			],
			'health' => ['score' => $total, 'label' => $health_label, 'parts' => $score],
			'reserves' => [
				'production' => (float) $r['reserve_created']['production'],
				'rnd' => (float) $r['reserve_created']['rnd'],
				'growth' => (float) $r['reserve_created']['growth'],
				'total' => (float) $r['reserves_total']
			]
		];
	}
}
