<?php
if (!defined('ABSPATH')) {
	exit();
}
$cur = Lemomiz_FD_Settings::get('currency_label', 'تومان');
$m = function ($v) {
	return Lemomiz_FD_Jalali::money($v);
};
$fa = function ($v) {
	return Lemomiz_FD_Jalali::to_persian_digits($v);
};
$is_main = (int) $jm === (int) $ctx['jm'];
if ($is_main) {
	Lemomiz_FD_Gateway::ensure_month_built($jy, $jm);
}
$site_gws = Lemomiz_FD_Gateway::site_gateways();
$gw_acc_json = ['active' => [], 'all' => [], 'owner' => []];
foreach (Lemomiz_FD_Finspace::account_parts(false) as $gw_aid => $gw_ap) {
	$gw_acc_json['all'][$gw_aid] = $gw_ap['name'];
	$gw_acc_json['owner'][$gw_aid] = $gw_ap['owner'];
}
foreach (Lemomiz_FD_Finspace::account_parts(true) as $gw_aid => $gw_ap) {
	$gw_acc_json['active'][$gw_aid] = $gw_ap['name'];
}
$models = Lemomiz_FD_Gateway::models();
$model_acc = [];
foreach ($models as $mm0) {
	$model_acc[(int) $mm0['id']] = (int) $mm0['account_id'];
}
$summary = Lemomiz_FD_Gateway::month_summary($jy, $jm);
$upcoming = $is_main
	? Lemomiz_FD_Gateway::upcoming_schedule(6)
	: ['labels' => [], 'by_model' => [], 'totals' => [], 'settled' => [], 'remaining' => []];
$monthly_agg = Lemomiz_FD_Gateway::monthly_aggregate($jy, $jm);
$f_model = isset($_GET['gw_model']) ? (int) $_GET['gw_model'] : 0;
$f_status = isset($_GET['gw_status']) ? sanitize_key(wp_unslash($_GET['gw_status'])) : '';
$f_from =
	isset($_GET['gw_from']) && '' !== trim((string) $_GET['gw_from'])
		? Lemomiz_FD_Jalali::shamsi_input_to_gregorian(wp_unslash($_GET['gw_from']))
		: '';
$f_to =
	isset($_GET['gw_to']) && '' !== trim((string) $_GET['gw_to'])
		? Lemomiz_FD_Jalali::shamsi_input_to_gregorian(wp_unslash($_GET['gw_to']))
		: '';
$gw_pp = isset($_GET['gw_pp']) ? (int) $_GET['gw_pp'] : 20;
if (!in_array($gw_pp, [20, 50, 100], true)) {
	$gw_pp = 20;
}
$gw_pg = isset($_GET['gw_pg']) ? max(1, (int) $_GET['gw_pg']) : 1;
$gw_scope = isset($_GET['gw_scope']) ? sanitize_key(wp_unslash($_GET['gw_scope'])) : 'now';
$gw_scope = in_array($gw_scope, ['now', 'future', 'all'], true) ? $gw_scope : 'now';
[$sc_y, $sc_m] = Lemomiz_FD_Jalali::current_shamsi();
$sc_rng = Lemomiz_FD_Jalali::shamsi_month_range($sc_y, $sc_m);
$sc_end = substr($sc_rng['end'], 0, 10);
$sc_next = gmdate('Y-m-d', strtotime($sc_end . ' +1 day'));
$recv_args = ['model_id' => $f_model, 'status' => $f_status, 'from' => $f_from, 'to' => $f_to];
$scope_cnt = [];
if ($is_main) {
	$scope_cnt['now'] = Lemomiz_FD_Gateway::count_receivables(
		array_merge($recv_args, ['to' => $f_to ? min($f_to, $sc_end) : $sc_end])
	);
	$scope_cnt['future'] = Lemomiz_FD_Gateway::count_receivables(
		array_merge($recv_args, ['from' => $f_from ? max($f_from, $sc_next) : $sc_next])
	);
	$scope_cnt['all'] = $scope_cnt['now'] + $scope_cnt['future'];
}
if ('now' === $gw_scope) {
	$recv_args['to'] = $f_to ? min($f_to, $sc_end) : $sc_end;
} elseif ('future' === $gw_scope) {
	$recv_args['from'] = $f_from ? max($f_from, $sc_next) : $sc_next;
}
$recv_total = $is_main ? Lemomiz_FD_Gateway::count_receivables($recv_args) : 0;
$recv_pages = max(1, (int) ceil($recv_total / $gw_pp));
$gw_pg = min($gw_pg, $recv_pages);
$recv = $is_main
	? Lemomiz_FD_Gateway::list_receivables($recv_args + ['limit' => $gw_pp, 'offset' => ($gw_pg - 1) * $gw_pp])
	: [];
$recv_def = [];
foreach ($recv as $r0) {
	$st0 = !empty($r0['settlement_id']) ? Lemomiz_FD_Gateway::get_settlement((int) $r0['settlement_id']) : null;
	$recv_def[(int) $r0['id']] =
		$st0 && (int) $st0['account_id'] > 0
			? (int) $st0['account_id']
			: (int) ($model_acc[(int) $r0['payment_model_id']] ?? 0);
}
$unmatched = Lemomiz_FD_Gateway::unmatched_orders($jy, $jm);
$c2c = Lemomiz_FD_Gateway::card_to_card_orders($jy, $jm);
$status_labels = [
	'unpaid' => 'دریافت نشده',
	'paid' => 'دریافت شد',
	'partial' => 'دریافت ناقص',
	'mismatch' => 'مغایرت دارد',
	'overdue' => 'عقب‌افتاده',
	'cancelled' => 'لغوشده'
];
$status_class = [
	'unpaid' => 'lmz-chip-muted',
	'paid' => 'lmz-chip-good',
	'partial' => 'lmz-chip-warn',
	'mismatch' => 'lmz-chip-danger',
	'overdue' => 'lmz-chip-overdue',
	'cancelled' => 'lmz-chip-muted'
];
$settle_labels = [
	'unsettled' => 'تسویه نشده',
	'settled' => 'تسویه شد',
	'mismatch' => 'مغایرت دارد',
	'partial' => 'تسویه ناقص'
];
$settle_class = [
	'unsettled' => 'lmz-chip-muted',
	'settled' => 'lmz-chip-good',
	'mismatch' => 'lmz-chip-danger',
	'partial' => 'lmz-chip-warn'
];
?>


<div class="lmz-cards lmz-cards-compact">
	<div class="lmz-card"><div class="lmz-card-label">فروش ثبت‌شده ماه</div><div class="lmz-card-value"><?php echo esc_html(
 	$m($summary['registered_sales'])
 ); ?> <small><?php echo esc_html($cur); ?></small></div></div>
	<div class="lmz-card"><div class="lmz-card-label">فروش نقدی ماه</div><div class="lmz-card-value"><?php echo esc_html(
 	$m($summary['cash_sales'])
 ); ?> <small><?php echo esc_html($cur); ?></small></div></div>
	<div class="lmz-card"><div class="lmz-card-label">فروش قسطی ماه <?php echo Lemomiz_FD_UI::info(
 	'کل سفارش‌های قسطیِ ثبت‌شده در این ماه'
 ); ?></div><div class="lmz-card-value"><?php echo esc_html(
	$m($summary['installment_sales'])
); ?> <small><?php echo esc_html($cur); ?></small></div></div>
	<div class="lmz-card lmz-card-primary"><div class="lmz-card-label">دریافت نقدی ماه <?php echo Lemomiz_FD_UI::info(
 	'نقدی همین ماه + اقساط سررسید این ماه'
 ); ?></div><div class="lmz-card-value"><?php echo esc_html(
	$m($summary['cash_receipt'])
); ?> <small><?php echo esc_html($cur); ?></small></div></div>
	<div class="lmz-card"><div class="lmz-card-label">اقساط سررسید این ماه <?php echo Lemomiz_FD_UI::info(
 	'از فروش‌های قسطی ماه‌های قبل'
 ); ?></div><div class="lmz-card-value"><?php echo esc_html(
	$m($summary['installment_due'])
); ?> <small><?php echo esc_html($cur); ?></small></div></div>
	<div class="lmz-card lmz-card-good"><div class="lmz-card-label">فروش محقق‌شده <?php echo Lemomiz_FD_UI::info(
 	'واریزهای واقعیِ ثبت‌شده در این ماه'
 ); ?></div><div class="lmz-card-value"><?php echo esc_html(
	$m($summary['actual_received'])
); ?> <small><?php echo esc_html($cur); ?></small></div></div>
</div>

<div class="lmz-panel">
	<div class="lmz-panel-head" style="display:flex;justify-content:space-between;align-items:center;">
		<h3>تسویه‌ی ماهانه‌ی درگاه‌ها <?php echo Lemomiz_FD_UI::info(
  	'به‌جای تأیید تک‌تکِ سفارش‌ها، مجموع دریافتِ مورد انتظارِ هر درگاه در این ماه را می‌بینید و یک واریزیِ کلیِ ماهانه ثبت می‌کنید. «خالص دریافت در حساب» = مبلغ واریزیِ واقعی (اگر ثبت شده) وگرنه «مورد انتظار منهای کسورات اضافه». «اختلاف» = واریزیِ واقعی منهای (مورد انتظار منهای کسورات اضافه).'
  ); ?> <small class="lmz-header-sum"><?php echo esc_html(
 	Lemomiz_FD_Jalali::$months[(int) $jm] . ' ' . $fa($jy)
 ); ?></small></h3>
	</div>
	<div class="lmz-table-scroll">
	<table class="lmz-table">
		<thead>
			<tr>
				<th>درگاه / مدل</th>
				<th>تعداد سفارش</th>
				<th>فروش ناخالص</th>
				<th>٪ کسر</th>
				<th>کسر درگاه</th>
				<th>مورد انتظار</th>
				<th>کارمزد/کسور اضافه</th>
				<th>واریز واقعی</th>
				<th>خالص در حساب</th>
				<th>اختلاف</th>
				<th>وضعیت</th>
				<th>تاریخ واریز</th>
				<th>حساب واریز</th>
				<th>عملیات</th>
				<th class="lmz-col-icon">تراکنش‌ها</th>
			</tr>
		</thead>
		<tbody>
		<?php if (empty($monthly_agg)): ?>
			<tr><td colspan="15" class="lmz-muted">برای این ماه هیچ اقساط قسطیِ سررسیدی وجود ندارد.</td></tr>
		<?php else:foreach ($monthly_agg as $ag):

  		$scls = isset($settle_class[$ag['status']]) ? $settle_class[$ag['status']] : 'lmz-chip-muted';
  		$sj = wp_json_encode([
  			'jy' => (int) $jy,
  			'jm' => (int) $jm,
  			'model_id' => (int) $ag['payment_model_id'],
  			'gateway' => $ag['gateway_name'],
  			'gross' => (float) $ag['gross'],
  			'fee' => (float) $ag['fee_amount'],
  			'expected' => (float) $ag['expected_net'],
  			'extra_fee' => (float) $ag['extra_fee'],
  			'actual' => null !== $ag['actual_received'] ? (float) $ag['actual_received'] : '',
  			'status' => $ag['status'],
  			'date' => $ag['actual_date'] ? Lemomiz_FD_Jalali::to_shamsi_string($ag['actual_date'], false) : '',
  			'note' => (string) $ag['note'],
  			'sid' => (int) $ag['settlement_id'],
  			'account' => (int) $ag['account_id'],
  			'def_acc' => (int) $ag['default_account_id']
  		]);
  		?>
			<tr>
				<td><?php echo esc_html($ag['gateway_name']); ?></td>
				<td><?php echo esc_html($fa($ag['order_count'])); ?></td>
				<td><?php echo esc_html($m($ag['gross'])); ?></td>
				<td><?php echo esc_html($fa(rtrim(rtrim(number_format((float) $ag['fee_percent'], 2), '0'), '.'))); ?>٪</td>
				<td><?php echo esc_html($m($ag['fee_amount'])); ?></td>
				<td><b><?php echo esc_html($m($ag['expected_net'])); ?></b></td>
				<td><?php echo $ag['extra_fee'] > 0 ? esc_html($m($ag['extra_fee'])) : '<span class="lmz-muted">۰</span>'; ?></td>
				<td><?php echo null !== $ag['actual_received']
    	? esc_html($m($ag['actual_received']))
    	: '<span class="lmz-muted">-</span>'; ?></td>
				<td><?php echo esc_html($m($ag['net_in_hand'])); ?></td>
				<td><?php echo 0 != (float) $ag['difference']
    	? '<span class="lmz-neg">' . esc_html($m($ag['difference'])) . '</span>'
    	: '<span class="lmz-muted">۰</span>'; ?></td>
				<td><span class="lmz-chip <?php echo esc_attr($scls); ?>"><?php echo esc_html(
	isset($settle_labels[$ag['status']]) ? $settle_labels[$ag['status']] : $ag['status']
); ?></span></td>
				<td><?php echo $ag['actual_date']
    	? esc_html(Lemomiz_FD_Jalali::to_shamsi_string($ag['actual_date']))
    	: '<span class="lmz-muted">-</span>'; ?></td>
				<td><?php
    echo Lemomiz_FD_Finspace::account_html($ag['account_id']);
    echo $ag['account_id'] && $ag['account_id'] !== $ag['default_account_id']
    	? ' <span class="lmz-chip lmz-chip-warn">غیر پیش‌فرض</span>'
    	: '';
    ?></td>
				<td class="lmz-actions">
					<button type="button" class="lmz-btn lmz-btn-ghost lmz-gw-settle" data-json="<?php echo esc_attr(
     	$sj
     ); ?>"><?php echo $ag['settlement_id'] ? 'ویرایش تسویه' : 'ثبت تسویه'; ?></button>
					<?php if ($ag['settlement_id']): ?>
						<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="gw_settlement_delete" data-id="<?php echo esc_attr(
      	$ag['settlement_id']
      ); ?>" data-confirm="این تسویه‌ی ماهانه حذف شود؟ اقساطِ متصل آزاد می‌شوند." title="حذف"><?php echo Lemomiz_FD_UI::icon(
	'trash',
	15
); ?></button>
					<?php endif; ?>
				</td>
				<td class="lmz-col-icon">
					<button type="button" class="lmz-icon-btn lmz-gw-recv-view" data-jy="<?php echo esc_attr(
     	(int) $jy
     ); ?>" data-jm="<?php echo esc_attr((int) $jm); ?>" data-model="<?php echo esc_attr(
	(int) $ag['payment_model_id']
); ?>" title="تراکنش‌های این تسویه" aria-label="<?php echo esc_attr(
	'تراکنش‌های ' . $ag['gateway_name']
); ?>"><?php echo Lemomiz_FD_UI::icon('eye', 15); ?></button>
				</td>
			</tr>
		<?php
  	endforeach;endif; ?>
		</tbody>
		<?php if (!empty($monthly_agg)):
  	$agt = ['order_count' => 0, 'gross' => 0.0, 'fee_amount' => 0.0, 'expected_net' => 0.0, 'extra_fee' => 0.0, 'actual' => 0.0, 'net_in_hand' => 0.0, 'difference' => 0.0];
  	$ag_has_actual = false;
  	foreach ($monthly_agg as $ag) {
  		foreach (['order_count', 'gross', 'fee_amount', 'expected_net', 'extra_fee', 'net_in_hand', 'difference'] as $k) {
  			$agt[$k] += (float) $ag[$k];
  		}
  		if (null !== $ag['actual_received']) {
  			$agt['actual'] += (float) $ag['actual_received'];
  			$ag_has_actual = true;
  		}
  	}
  	?>
		<tfoot>
			<tr class="lmz-row-total">
				<td>جمع کل</td>
				<td><?php echo esc_html($fa((int) $agt['order_count'])); ?></td>
				<td><?php echo esc_html($m($agt['gross'])); ?></td>
				<td></td>
				<td><?php echo esc_html($m($agt['fee_amount'])); ?></td>
				<td><b><?php echo esc_html($m($agt['expected_net'])); ?></b></td>
				<td><?php echo esc_html($m($agt['extra_fee'])); ?></td>
				<td><?php echo $ag_has_actual ? esc_html($m($agt['actual'])) : '<span class="lmz-muted">-</span>'; ?></td>
				<td><?php echo esc_html($m($agt['net_in_hand'])); ?></td>
				<td><?php echo 0 != round($agt['difference'], 2)
    	? '<span class="lmz-neg">' . esc_html($m($agt['difference'])) . '</span>'
    	: '<span class="lmz-muted">۰</span>'; ?></td>
				<td colspan="5"></td>
			</tr>
		</tfoot>
		<?php endif; ?>
	</table>
	</div>
</div>

<!--lmz-shared:bottom-->
<div class="lmz-panel">
	<h3>برنامه‌ی واریز ماه‌های آینده <small class="lmz-header-sum">فقط درگاه‌های قسطی</small></h3>
	<div class="lmz-table-scroll">
	<table class="lmz-table">
		<thead>
			<tr>
				<th>ماه</th>
				<?php foreach ($upcoming['by_model'] as $bm): ?>
					<th><?php echo esc_html($bm['name']); ?></th>
				<?php endforeach; ?>
				<th>جمع کل مورد انتظار</th>
				<th>جمع تسویه‌شده</th>
				<th>جمع باقی‌مانده</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($upcoming['labels'] as $i => $lbl): ?>
			<tr>
				<td><?php echo esc_html($lbl); ?></td>
				<?php foreach ($upcoming['by_model'] as $bm): ?>
					<td><?php echo esc_html($m($bm['data'][$i])); ?></td>
				<?php endforeach; ?>
				<td><b><?php echo esc_html($m($upcoming['totals'][$i])); ?></b></td>
				<td><span class="lmz-pos"><?php echo esc_html(
    	$m(isset($upcoming['settled'][$i]) ? $upcoming['settled'][$i] : 0)
    ); ?></span></td>
				<td><?php echo esc_html($m(isset($upcoming['remaining'][$i]) ? $upcoming['remaining'][$i] : 0)); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
		<tfoot>
			<tr class="lmz-row-total">
				<td>جمع</td>
				<?php foreach ($upcoming['by_model'] as $bm): ?>
					<td><?php echo esc_html($m(array_sum($bm['data']))); ?></td>
				<?php endforeach; ?>
				<td><b><?php echo esc_html($m(array_sum($upcoming['totals']))); ?></b></td>
				<td><span class="lmz-pos"><?php echo esc_html($m(array_sum($upcoming['settled']))); ?></span></td>
				<td><?php echo esc_html($m(array_sum($upcoming['remaining']))); ?></td>
			</tr>
		</tfoot>
	</table>
	</div>
	<div class="lmz-chart-box"><canvas id="lmz-gw-upcoming-chart"></canvas></div>
	<script type="application/json" id="lmz-gw-upcoming-data"><?php echo wp_json_encode([
 	'labels' => $upcoming['labels'],
 	'totals' => $upcoming['totals'],
 	'settled' => $upcoming['settled'],
 	'remaining' => $upcoming['remaining'],
 	'currency' => $cur
 ]); ?></script>
</div>

<!--/lmz-shared-->
<?php if (!empty($c2c)):

	$c2c_open = 0;
	$c2c_sum = 0.0;
	foreach ($c2c as $cc) {
		$c2c_sum += (float) $cc['order']['total'];
		if (empty($cc['rec']['account_id'])) {
			$c2c_open++;
		}
	}
	?>
<div class="lmz-panel" id="lmz-c2c">
	<div class="lmz-panel-head">
		<h3><?php echo Lemomiz_FD_UI::icon('wallet', 16); ?> کارت به کارت، <?php echo esc_html(
 	Lemomiz_FD_Jalali::$months[(int) $jm]
 ); ?> <?php echo Lemomiz_FD_UI::info(
 	'پرداخت‌های کارت به کارت تکی هستند و مدل درگاه ندارند؛ فقط حسابی را که پول به آن واریز شده انتخاب کنید تا مانده‌ی همان حساب بالا برود.'
 ); ?></h3>
		<span class="lmz-sales-count"><?php echo esc_html($fa(count($c2c))); ?> سفارش · <?php
 echo esc_html($m($c2c_sum) . ' ' . $cur);
 echo $c2c_open ? ' · <span class="lmz-neg">' . esc_html($fa($c2c_open)) . ' بدون حساب</span>' : '';
 ?></span>
	</div>
	<div class="lmz-table-scroll">
	<table class="lmz-table lmz-table-sm">
		<thead><tr><th>سفارش</th><th>تاریخ</th><th>مشتری</th><th>مبلغ سفارش</th><th>کارمزد</th><th>واریز واقعی</th><th>حساب</th><th>وضعیت</th><th></th></tr></thead>
		<tbody>
		<?php foreach ($c2c as $cc):

  	$o = $cc['order'];
  	$rec = $cc['rec'];
  	$acc = $rec && !empty($rec['account_id']) ? (int) $rec['account_id'] : 0;
  	$cj = wp_json_encode([
  		'order_id' => (int) $o['id'],
  		'c2c_label' => '#' . $o['number'] . '، ' . Lemomiz_FD_Jalali::money($o['total']) . ' ' . $cur,
  		'account_id' => $acc ? $acc : '',
  		'fee' => $rec ? (float) $rec['fee_amount'] : 0,
  		'actual' =>
  			$rec && null !== $rec['actual_paid_amount'] ? (float) $rec['actual_paid_amount'] : (float) $o['total'],
  		'date' => Lemomiz_FD_Jalali::to_shamsi_string(
  			$rec && $rec['actual_paid_date'] ? $rec['actual_paid_date'] : $o['date'],
  			false
  		),
  		'note' => $rec ? (string) $rec['note'] : ''
  	]);
  	?>
			<tr class="<?php echo $acc ? 'lmz-inst-paid' : 'lmz-inst-due'; ?>">
				<td>#<?php echo esc_html($fa($o['number'])); ?></td>
				<td><?php echo esc_html(Lemomiz_FD_Jalali::to_shamsi_string($o['date'])); ?></td>
				<td><?php echo esc_html(!empty($o['customer_name']) ? $o['customer_name'] : '-'); ?></td>
				<td><?php echo esc_html($m($o['total'])); ?></td>
				<td><?php echo $rec && (float) $rec['fee_amount'] > 0 ? esc_html($m($rec['fee_amount'])) : '-'; ?></td>
				<td><?php echo $rec ? '<b>' . esc_html($m($rec['actual_paid_amount'])) . '</b>' : '-'; ?></td>
				<td><?php echo Lemomiz_FD_Finspace::account_html($acc); ?></td>
				<td><?php echo $acc
    	? '<span class="lmz-status is-ok is-static">' .
    		Lemomiz_FD_UI::icon('check-circle', 14) .
    		'<span>تسویه شد</span></span>'
    	: '<span class="lmz-status is-wait is-static">' .
    		Lemomiz_FD_UI::icon('clock', 14) .
    		'<span>تعیین نشده</span></span>'; ?></td>
				<td class="lmz-actions">
					<button type="button" class="lmz-btn lmz-btn-sm <?php echo $acc
     	? 'lmz-btn-light'
     	: ''; ?> lmz-edit" data-target="#lmz-c2c-form" data-json="<?php echo esc_attr($cj); ?>"><?php echo $acc
	? 'ویرایش تسویه'
	: 'ثبت تسویه'; ?></button>
					<?php if ($acc): ?>
						<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="c2c_save" data-id="<?php echo esc_attr(
      	(int) $o['id']
      ); ?>" data-confirm="تسویه‌ی این سفارش پاک شود؟" title="پاک‌کردن تسویه" aria-label="پاک‌کردن تسویه"><?php echo Lemomiz_FD_UI::icon(
	'trash',
	15
); ?></button>
					<?php endif; ?>
				</td>
			</tr>
		<?php
  endforeach; ?>
		</tbody>
	</table>
	</div>
</div>
<div class="lmz-popup" id="lmz-pop-c2c" hidden>
	<div class="lmz-popup-card" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-c2c-title">
		<div class="lmz-popup-head"><h3 id="lmz-pop-c2c-title">تسویه‌ی کارت به کارت <?php echo Lemomiz_FD_UI::info(
  	'کارمزد به‌صورت هزینه‌ی «کارمزد تراکنش» همان حساب ثبت می‌شود و مبلغ واریز واقعی به مانده‌ی حساب اضافه می‌شود.'
  ); ?></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
		<form id="lmz-c2c-form" class="lmz-ajax-form lmz-form" data-route="c2c_save">
			<input type="hidden" name="order_id" value="0">
			<div class="lmz-field lmz-field-wide"><label>سفارش</label><input class="lmz-input" type="text" name="c2c_label" readonly tabindex="-1"></div>
			<div class="lmz-field"><label>واریز به حساب *</label><select name="account_id" required><option value="">انتخاب حساب</option><?php echo Lemomiz_FD_Finspace::account_options(Lemomiz_FD_Finspace::account_parts(true)); ?></select></div>
			<div class="lmz-field"><label>تاریخ واریز</label><input class="lmz-input lmz-date" type="text" name="date" readonly autocomplete="off"></div>
			<div class="lmz-field"><label>کارمزد / کسورات (<?php echo esc_html(
   	$cur
   ); ?>)</label><input class="lmz-input lmz-money" type="text" name="fee" inputmode="decimal" value="0"></div>
			<div class="lmz-field"><label>مبلغ واریزی واقعی (<?php echo esc_html(
   	$cur
   ); ?>)</label><input class="lmz-input lmz-money" type="text" name="actual" inputmode="decimal"></div>
			<div class="lmz-field lmz-field-wide"><label>توضیحات</label><input class="lmz-input" type="text" name="note"></div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn"><?php echo Lemomiz_FD_UI::icon(
   	'check'
   ); ?> ذخیره تسویه</button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
		</form>
	</div>
</div>
<?php
endif; ?>

<?php if (!empty($unmatched)): ?>
<div class="lmz-panel" id="lmz-gw-unmatched">
	<h3>سفارش‌های بدون مدلِ منطبق (این ماه) <small class="lmz-header-sum"><?php echo esc_html(
 	$fa(count($unmatched))
 ); ?> سفارش</small></h3>
	<div class="lmz-table-scroll">
	<table class="lmz-table">
		<thead><tr><th>شماره سفارش</th><th>تاریخ</th><th>روش پرداخت</th><th>مبلغ</th><th>اتصال به مدل</th><th></th></tr></thead>
		<tbody>
		<?php foreach (array_slice($unmatched, 0, 50) as $o): ?>
			<tr>
				<td><?php echo esc_html($fa($o['number'])); ?></td>
				<td><?php echo esc_html(Lemomiz_FD_Jalali::to_shamsi_string($o['date'])); ?></td>
				<td><?php echo esc_html($o['payment_title']); ?></td>
				<td><?php echo esc_html($m($o['total'])); ?></td>
				<td class="lmz-actions">
					<span class="lmz-gw-assign" data-order="<?php echo esc_attr($o['id']); ?>">
						<select class="lmz-select lmz-gw-assign-model">
							<option value="">انتخاب مدل…</option>
							<?php foreach ($models as $mm): ?>
								<option value="<?php echo esc_attr($mm['id']); ?>"><?php echo esc_html($mm['name']); ?></option>
							<?php endforeach; ?>
						</select>
						<button type="button" class="lmz-btn lmz-btn-ghost lmz-gw-assign-btn">ساخت برنامه</button>
					</span>
				</td>
				<td class="lmz-actions">
					<?php
     $wc_o = function_exists('wc_get_order') ? wc_get_order((int) $o['id']) : null;
     $o_edit =
     	$wc_o && method_exists($wc_o, 'get_edit_order_url')
     		? $wc_o->get_edit_order_url()
     		: admin_url('post.php?post=' . (int) $o['id'] . '&action=edit');
     ?>
					<a class="lmz-icon-btn" href="<?php echo esc_url(
     	$o_edit
     ); ?>" target="_blank" rel="noopener" title="ویرایش سفارش در ووکامرس" aria-label="ویرایش سفارش <?php echo esc_attr(
	$o['number']
); ?> در ووکامرس">↗</a>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	</div>
</div>
<?php endif; ?>

<!--lmz-shared:bottom-->
<script type="application/json" id="lmz-gw-accounts"><?php echo wp_json_encode(
	$gw_acc_json,
	JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
); ?></script>
<div class="lmz-panel lmz-list" id="lmz-recv">
	<div class="lmz-list-head">
		<h3>اقساط و دریافت‌ها <small class="lmz-list-count"><?php echo esc_html($fa($recv_total)); ?> قسط</small></h3>
		<div class="lmz-list-head-tools">
			<select name="gw_pp" form="lmz-recv-filter" class="lmz-select lmz-list-pp" aria-label="تعداد در هر صفحه" onchange="this.form.submit()"><?php foreach (
   	[20, 50, 100]
   	as $ppo
   ): ?><option value="<?php echo esc_attr($ppo); ?>" <?php selected($gw_pp, $ppo); ?>><?php echo esc_html(
	$fa($ppo)
); ?> در هر صفحه</option><?php endforeach; ?></select>
		</div>
	</div>
	<nav class="lmz-seg-tabs lmz-scope-tabs" aria-label="بازه‌ی اقساط">
		<?php foreach (
  	['now' => 'سررسید تا پایان این ماه', 'future' => 'اقساط ماه‌های آینده', 'all' => 'همه']
  	as $sk => $sl
  ): ?>
			<a class="lmz-seg-tab <?php echo $sk === $gw_scope ? 'is-active' : ''; ?>" <?php echo $sk === $gw_scope
	? 'aria-current="true"'
	: ''; ?> href="<?php echo esc_url(
 	Lemomiz_FD_Admin_App::view_url('gateways', $jy, $jm, [
 		'gw_model' => $f_model,
 		'gw_status' => $f_status,
 		'gw_pp' => $gw_pp,
 		'gw_scope' => $sk
 	]) . '#lmz-recv'
 ); ?>"><?php echo esc_html($sl); ?> <span><?php echo esc_html($fa((int) ($scope_cnt[$sk] ?? 0))); ?></span></a>
		<?php endforeach; ?>
	</nav>
	<form method="get" class="lmz-list-tools" id="lmz-recv-filter" role="search">
		<input type="hidden" name="page" value="<?php echo esc_attr(LEMOMIZ_FD_SLUG); ?>">
		<input type="hidden" name="view" value="gateways">
		<input type="hidden" name="jy" value="<?php echo esc_attr($jy); ?>">
		<input type="hidden" name="jm" value="<?php echo esc_attr($jm); ?>">
		<input type="hidden" name="gw_scope" value="<?php echo esc_attr($gw_scope); ?>">
		<select name="gw_model" class="lmz-select" aria-label="درگاه">
			<option value="0">همه‌ی درگاه‌ها</option>
			<?php foreach ($models as $mm): ?>
				<option value="<?php echo esc_attr($mm['id']); ?>" <?php selected($f_model, $mm['id']); ?>><?php echo esc_html(
	$mm['name']
); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="gw_status" class="lmz-select" aria-label="وضعیت">
			<option value="">همه‌ی وضعیت‌ها</option>
			<option value="unpaid" <?php selected($f_status, 'unpaid'); ?>>دریافت نشده</option>
			<option value="paid" <?php selected($f_status, 'paid'); ?>>دریافت شد</option>
			<option value="partial" <?php selected($f_status, 'partial'); ?>>دریافت ناقص</option>
		</select>
		<div class="lmz-list-actions">
			<button type="submit" class="lmz-btn">اعمال</button>
			<?php if ($f_model || '' !== $f_status): ?><a class="lmz-btn lmz-btn-ghost" href="<?php echo esc_url(
	Lemomiz_FD_Admin_App::view_url('gateways', $jy, $jm, ['gw_scope' => $gw_scope]) . '#lmz-recv'
); ?>">پاک‌کردن فیلترها</a><?php endif; ?>
		</div>
	</form>
	<div class="lmz-table-scroll">
	<table class="lmz-table">
		<thead><tr><th>سفارش</th><th>درگاه</th><th>قسط</th><th>سررسید</th><th>ناخالص</th><th>کارمزد</th><th>خالص مورد انتظار</th><th>اختلاف</th><th>حساب واریز</th><th>وضعیت</th><th>عملیات</th></tr></thead>
		<tbody>
		<?php if (empty($recv)): ?>
			<tr><td colspan="11" class="lmz-muted">قسطی با این فیلترها یافت نشد.</td></tr>
		<?php else:foreach ($recv as $r):

  		$overdue = 'unpaid' === $r['paid_status'] && $r['due_date'] < current_time('Y-m-d');
  		$scls = isset($status_class[$r['paid_status']]) ? $status_class[$r['paid_status']] : 'lmz-chip-muted';
  		if ($overdue) {
  			$scls = 'lmz-chip-overdue';
  		}
  		$rj = wp_json_encode([
  			'id' => (int) $r['id'],
  			'expected' => (float) $r['net_expected_amount'],
  			'amount' => null !== $r['actual_paid_amount'] ? (float) $r['actual_paid_amount'] : '',
  			'order' => $r['order_number'],
  			'date' => $r['actual_paid_date']
  				? Lemomiz_FD_Jalali::to_shamsi_string($r['actual_paid_date'], false)
  				: '',
  			'note' => (string) $r['note'],
  			'account' => (int) $r['account_id'],
  			'def_acc' => $recv_def[(int) $r['id']]
  		]);
  		$r_acc = (int) $r['account_id'] > 0 ? (int) $r['account_id'] : $recv_def[(int) $r['id']];
  		?>
			<tr class="<?php echo $overdue ? 'lmz-inst-overdue' : ''; ?>">
				<td><?php echo esc_html($fa($r['order_number'])); ?></td>
				<td><?php echo esc_html($r['gateway_name']); ?></td>
				<td><?php echo esc_html($fa($r['installment_number']) . '/' . $fa($r['total_installments'])); ?></td>
				<td><?php echo esc_html(Lemomiz_FD_Jalali::to_shamsi_string($r['due_date'])); ?></td>
				<td><?php echo esc_html($m($r['gross_installment_amount'])); ?></td>
				<td><?php echo esc_html($m($r['fee_amount'])); ?></td>
				<td><b><?php echo esc_html($m($r['net_expected_amount'])); ?></b></td>
				<td><?php echo 0 != (float) $r['difference_amount']
    	? '<span class="lmz-neg">' . esc_html($m($r['difference_amount'])) . '</span>'
    	: '<span class="lmz-muted">۰</span>'; ?></td>
				<td><?php
    echo Lemomiz_FD_Finspace::account_html($r_acc);
    echo (int) $r['account_id'] > 0 && (int) $r['account_id'] !== $recv_def[(int) $r['id']]
    	? ' <span class="lmz-chip lmz-chip-warn">غیر پیش‌فرض</span>'
    	: '';
    ?></td>
				<td><span class="lmz-chip <?php echo esc_attr($scls); ?>"><?php echo esc_html(
	isset($status_labels[$r['paid_status']]) ? $status_labels[$r['paid_status']] : $r['paid_status']
); ?></span></td>
				<td class="lmz-actions">
					<button type="button" class="lmz-btn lmz-btn-ghost lmz-gw-pay" data-json="<?php echo esc_attr(
     	$rj
     ); ?>">ثبت واریزی</button>
					<?php if (null !== $r['actual_paid_amount']): ?>
						<button type="button" class="lmz-btn lmz-btn-ghost lmz-del" data-route="gw_receivable_clear" data-id="<?php echo esc_attr(
      	$r['id']
      ); ?>" data-confirm="واریزی این قسط پاک شود؟">پاک‌کردن واریز</button>
					<?php endif; ?>
				</td>
			</tr>
		<?php
  	endforeach;endif; ?>
		</tbody>
	</table>
	</div>
	<?php if ($recv_pages > 1): ?>
		<div class="lmz-pagination-bar lmz-list-foot">
			<span class="lmz-muted lmz-tiny">مجموع <?php echo esc_html($fa($recv_total)); ?> قسط، صفحه <?php echo esc_html(
 	$fa($gw_pg)
 ); ?> از <?php echo esc_html($fa($recv_pages)); ?></span>
			<div class="lmz-pagination">
				<?php
    $pg_base = ['gw_model' => $f_model, 'gw_status' => $f_status, 'gw_pp' => $gw_pp, 'gw_scope' => $gw_scope];
    for ($i = 1; $i <= $recv_pages; $i++):
    	if ($recv_pages > 12 && $i > 2 && $i < $recv_pages - 1 && abs($i - $gw_pg) > 2) {
    		if (3 === $i || $recv_pages - 2 === $i) {
    			echo '<span class="lmz-page-gap">…</span>';
    		}
    		continue;
    	} ?>
					<a class="lmz-page-link <?php echo $i === $gw_pg ? 'is-active' : ''; ?>" href="<?php echo esc_url(
	Lemomiz_FD_Admin_App::view_url('gateways', $jy, $jm, $pg_base + ['gw_pg' => $i]) . '#lmz-recv'
); ?>"><?php echo esc_html($fa($i)); ?></a>
				<?php
    endfor;
    ?>
			</div>
		</div>
	<?php endif; ?>
</div>

<!--/lmz-shared-->
<!--lmz-shared:bottom-->
<div class="lmz-panel">
	<h3>ساخت برنامه‌ی اقساط برای سفارش‌های قبلی</h3>
	<p class="lmz-muted">سفارش‌های معتبر WooCommerce بررسی و بر اساس کلیدواژه‌های مدل‌ها، برنامه‌ی دریافت ساخته می‌شود. سفارش‌هایی که قبلاً برنامه دارند دوباره ساخته نمی‌شوند. عملیات مرحله‌به‌مرحله (batch) انجام می‌شود.</p>
	<button type="button" class="lmz-btn" id="lmz-gw-backfill">شروع ساخت دسته‌ای</button>
	<div id="lmz-gw-backfill-log" class="lmz-muted lmz-tiny" style="margin-top:10px;white-space:pre-line;"></div>
</div>
<!--/lmz-shared-->
<!--lmz-shared:foot-->
<p class="lmz-note"><b>فروش قسطی ماه</b> جمع سفارش‌های قسطیِ ثبت‌شده در همین ماه است؛ <b>اقساط سررسید این ماه</b> مبلغی است که از فروش‌های قسطیِ ماه‌های قبل باید در این ماه واریز شود. <b>فروش محقق‌شده</b> جمع واریزهای واقعیِ ثبت‌شده است.</p>
<p class="lmz-note">برنامه‌ی واریز ماه‌های آینده فقط درگاه‌های قسطی را نشان می‌دهد؛ درگاه‌های نقدی همان لحظه به حساب واریز می‌شوند. سفارش‌های بدون مدل را می‌توانید با ↗ در ووکامرس باز و اصلاح کنید یا مستقیم به یک مدل وصل کنید.</p>
<!--/lmz-shared-->
