<?php
if (!defined('ABSPATH')) {
	exit();
}
$cur = Lemomiz_FD_Settings::get('currency_label', 'تومان');
$categories = Lemomiz_FD_Calculator::expense_categories();
$acc_all = Lemomiz_FD_Finspace::accounts_for_select(false);
$people = Lemomiz_FD_Personnel::all();
$py = Lemomiz_FD_Calculator::payments_year($jy);
$fa = function ($v) {
	return Lemomiz_FD_Jalali::to_persian_digits($v);
};
$money = function ($v) {
	return Lemomiz_FD_Jalali::money($v);
};
$names = [];
foreach ($people as $pp) {
	$names[(int) $pp['id']] = $pp['full_name'];
}
$items = $py['items'][(int) $jm];
$m_exp = (float) $py['m_exp'][(int) $jm];
$m_pend = (float) $py['m_pend'][(int) $jm];
$m_sal = (float) $py['m_sal'][(int) $jm];
$m_tx = (float) $py['m_tx'][(int) $jm];
$m_inst = (float) $py['m_inst'][(int) $jm];
$m_instp = (float) $py['m_inst_paid'][(int) $jm];
$loans_u = Lemomiz_FD_Admin_App::view_url('loans');
$m_cat = (array) $py['m_cat'][(int) $jm];
$month_l = Lemomiz_FD_Jalali::$months[(int) $jm] . ' ' . $fa($jy);
$acc_l = function ($id) use ($acc_all) {
	return Lemomiz_FD_Finspace::account_html($id);
};
$kinds = [
	'expense' => ['هزینه', 'lmz-chip-danger', 'receipt'],
	'salary' => ['حقوق', 'lmz-chip-warn', 'user'],
	'transfer' => ['انتقال', 'lmz-chip-muted', 'transfer'],
	'installment' => ['قسط', 'lmz-chip-inst', 'repeat']
];
$i = function ($n, $s = 16) {
	return Lemomiz_FD_UI::icon($n, $s);
};
$q_of = function ($parts) {
	$s = implode(' ', array_filter(array_map('strval', $parts)));
	return function_exists('mb_strtolower') ? mb_strtolower($s) : strtolower($s);
};
?>
<!--lmz-shared:actions-->
<button type="button" class="lmz-btn" data-lmz-open="#lmz-pop-txn"><?php echo $i('plus'); ?> ثبت تراکنش</button>
<!--/lmz-shared-->

<div class="lmz-sales-wrap lmz-sf-wrap" data-currency="<?php echo esc_attr($cur); ?>" data-noun="ردیف">
	<div class="lmz-section-bar">
		<h3 class="lmz-section-title">پرداخت‌ها و هزینه‌ها، <?php echo esc_html($month_l); ?></h3>
	</div>

	<div class="lmz-kpi-row lmz-kpi-row-4">
		<div class="lmz-kpi lmz-kpi-expense">
			<span class="lmz-kpi-ico"><?php echo $i('receipt', 18); ?></span>
			<div><span class="lmz-kpi-label">هزینه‌های محقق‌شده <?php echo Lemomiz_FD_UI::info(
   	'جمع هزینه‌هایی که «محقق» شده‌اند؛ همین عدد در سود و زیان ماه و مانده‌ی حساب‌ها حساب می‌شود.'
   ); ?></span><b class="lmz-kpi-value"><?php echo esc_html($money($m_exp)); ?> <small><?php echo esc_html(
 	$cur
 ); ?></small></b></div>
		</div>
		<div class="lmz-kpi lmz-kpi-salary">
			<span class="lmz-kpi-ico"><?php echo $i('user', 18); ?></span>
			<div><span class="lmz-kpi-label">حقوق پرداختی <?php echo Lemomiz_FD_UI::info(
   	'پرداخت‌های حقوق و دستمزد این ماه. حقوقِ تعلق‌گرفته (نه پرداختی) از بخش پرسنل در سود و زیان می‌آید، پس این عدد دوباره هزینه حساب نمی‌شود.'
   ); ?></span><b class="lmz-kpi-value"><?php echo esc_html($money($m_sal)); ?> <small><?php echo esc_html(
 	$cur
 ); ?></small></b></div>
		</div>
		<div class="lmz-kpi lmz-kpi-transfer">
			<span class="lmz-kpi-ico"><?php echo $i('transfer', 18); ?></span>
			<div><span class="lmz-kpi-label">انتقال بین حساب‌ها <?php echo Lemomiz_FD_UI::info(
   	'جابه‌جایی پول بین حساب‌ها هزینه نیست و در سود و زیان نمی‌آید؛ فقط مانده‌ی حساب‌ها را تغییر می‌دهد.'
   ); ?></span><b class="lmz-kpi-value"><?php echo esc_html($money($m_tx)); ?> <small><?php echo esc_html(
 	$cur
 ); ?></small></b></div>
		</div>
		<div class="lmz-kpi lmz-kpi-brand">
			<span class="lmz-kpi-ico"><?php echo $i('repeat', 18); ?></span>
			<div><span class="lmz-kpi-label">اقساط و تعهدات <?php echo Lemomiz_FD_UI::info(
   	'قسط‌هایی که سررسیدشان در این ماه است. ساخت، ویرایش و پرداخت آن‌ها فقط در بخش «تعهدات و اقساط» انجام می‌شود و این‌جا فقط نمایش داده می‌شوند.'
   ); ?></span><b class="lmz-kpi-value"><?php echo esc_html($money($m_inst)); ?> <small><?php echo esc_html(
 	$cur
 ); ?></small></b><?php if ($m_inst > 0): ?><small class="lmz-kpi-sub"><?php echo esc_html(
	$m_instp >= $m_inst - 0.5 ? 'همه پرداخت شده' : 'پرداخت‌شده ' . Lemomiz_FD_UI::millions_label($m_instp)
); ?></small><?php endif; ?></div>
		</div>
	</div>

	<?php if ($m_pend > 0 || $m_cat || $m_inst > 0): ?>
	<div class="lmz-pill-row" role="group" aria-label="فیلتر سریع بر اساس دسته">
		<?php if ($m_pend > 0): ?>
			<button type="button" class="lmz-pill lmz-card-filter lmz-pill-wait" data-sf-st="pending" aria-pressed="false" title="هنوز در حساب‌ها منظور نشده، برای فیلتر بزنید">
				<?php echo $i('clock', 14); ?><span>در انتظار تأیید</span><b><?php echo esc_html($money($m_pend)); ?></b>
			</button>
		<?php endif; ?>
		<?php if ($m_inst > 0): ?>
			<button type="button" class="lmz-pill lmz-card-filter" data-sf-cat="installment" aria-pressed="false" title="فقط قسط‌ها">
				<?php echo $i('repeat', 14); ?><span>اقساط</span><b><?php echo esc_html($money($m_inst)); ?></b>
			</button>
		<?php endif; ?>
		<?php foreach ($m_cat as $ck => $camt): ?>
			<button type="button" class="lmz-pill lmz-card-filter" data-sf-cat="<?php echo esc_attr(
   	$ck
   ); ?>" aria-pressed="false" title="فقط ردیف‌های این دسته">
				<span><?php echo esc_html($categories[$ck] ?? 'سایر'); ?></span><b><?php echo esc_html($money($camt)); ?></b>
			</button>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<div class="lmz-panel lmz-list">
		<div class="lmz-panel-head lmz-sales-head lmz-list-head">
			<h3>فهرست پرداخت‌ها و هزینه‌ها</h3>
			<span class="lmz-sales-count" aria-live="polite"></span>
		</div>
		<?php if (empty($items)): ?>
			<div class="lmz-empty">
				<?php echo $i('receipt', 28); ?>
				<p>در <?php echo esc_html($month_l); ?> پرداخت یا هزینه‌ای ثبت نشده است.</p>
				<button type="button" class="lmz-btn" data-lmz-open="#lmz-pop-txn"><?php echo $i('plus'); ?> ثبت تراکنش</button>
			</div>
		<?php else: ?>
			<div class="lmz-list-tools lmz-sales-tools lmz-sales-tools-5" role="search">
				<input type="search" class="lmz-input lmz-sf-q lmz-list-q" placeholder="جست‌وجو: عنوان، فرد، حساب…" aria-label="جست‌وجو در پرداخت‌ها">
				<select class="lmz-select lmz-sf-pm" aria-label="نوع تراکنش">
					<option value="">همه‌ی انواع</option>
					<option value="expense">هزینه</option>
					<option value="salary">حقوق و دستمزد</option>
					<option value="transfer">انتقال پول</option>
					<option value="installment">قسط و تعهد</option>
				</select>
				<select class="lmz-select lmz-sf-cat" aria-label="دسته">
					<option value="">همه‌ی دسته‌ها</option>
					<?php foreach ($categories as $ck => $cl): ?><option value="<?php echo esc_attr($ck); ?>"><?php echo esc_html(
	$cl
); ?></option><?php endforeach; ?>
					<option value="installment">اقساط و تعهدات</option>
				</select>
				<select class="lmz-select lmz-sf-st" aria-label="وضعیت">
					<option value="">همه‌ی وضعیت‌ها</option>
					<option value="ok">محقق / انجام‌شده</option>
					<option value="pending">در انتظار</option>
				</select>
				<select class="lmz-select lmz-sf-sort" aria-label="مرتب‌سازی">
					<option value="date_desc">جدیدترین</option>
					<option value="date_asc">قدیمی‌ترین</option>
					<option value="total_desc">بیشترین مبلغ</option>
					<option value="total_asc">کمترین مبلغ</option>
				</select>
				<button type="button" class="lmz-btn lmz-btn-ghost lmz-sf-reset lmz-list-reset">پاک‌کردن فیلترها</button>
			</div>
			<div class="lmz-table-scroll">
			<table class="lmz-table lmz-table-sm lmz-pay-table lmz-sf-table">
				<thead><tr>
					<th><button type="button" class="lmz-th-sort" data-sort="date">تاریخ</button></th>
					<th>نوع</th><th>عنوان</th><th>دسته / طرف</th>
					<th><button type="button" class="lmz-th-sort" data-sort="total">مبلغ</button></th>
					<th>حساب</th><th>وضعیت</th><th></th>
				</tr></thead>
				<tbody>
				<?php foreach ($items as $it):

    	$r = $it['row'];
    	$kind = $it['kind'];
    	$k = $kinds[$kind];
    	$ts = strtotime((string) $it['date']);
    	if ('expense' === $kind):

    		$is_auto = !empty($r['source_ref']) && 0 === strpos((string) $r['source_ref'], 'settle:');
    		$title = $r['description'] ? $r['description'] : ($r['paid_to'] ? $r['paid_to'] : '-');
    		$cat_l = $categories[$r['category']] ?? $r['category'];
    		$json = wp_json_encode([
    			'id' => (int) $r['id'],
    			'kind' => 'expense',
    			'title' => (string) $title,
    			'date' => Lemomiz_FD_Jalali::to_shamsi_string($r['expense_date'], false),
    			'category' => $r['category'],
    			'amount' => (float) $r['amount'],
    			'account_id' => $r['account_id'] ? (int) $r['account_id'] : '',
    			'note' => (string) $r['note'],
    			'is_realized' => $it['ok'] ? 1 : 0
    		]);
    		?>
						<tr id="lmz-exp-<?php echo esc_attr((int) $r['id']); ?>" class="lmz-sf-row <?php echo $it['ok']
	? 'lmz-row-ok'
	: 'lmz-row-pending'; ?>" data-pm="expense" data-st="<?php echo $it['ok']
	? 'ok'
	: 'pending'; ?>" data-cat="<?php echo esc_attr($r['category']); ?>" data-total="<?php echo esc_attr(
	(float) $r['amount']
); ?>" data-ts="<?php echo esc_attr($ts); ?>" data-q="<?php echo esc_attr(
	$q_of([$title, $cat_l, $r['note'], $acc_all[(int) $r['account_id']] ?? ''])
); ?>">
							<td><?php echo esc_html(Lemomiz_FD_Jalali::to_shamsi_string($r['expense_date'])); ?></td>
							<td><span class="lmz-chip <?php echo esc_attr($k[1]); ?>"><?php echo $i($k[2], 12); ?> <?php echo esc_html(
 	$k[0]
 ); ?></span><?php echo $is_auto ? ' <span class="lmz-chip lmz-chip-auto">خودکار</span>' : ''; ?></td>
							<td><b><?php echo esc_html($title); ?></b><?php echo $r['note']
	? '<br><small class="lmz-muted">' . esc_html(wp_trim_words($r['note'], 12)) . '</small>'
	: ''; ?></td>
							<td><?php echo esc_html($cat_l); ?></td>
							<td><b><?php echo esc_html($money($r['amount'])); ?></b></td>
							<td><?php echo $acc_l($r['account_id']); ?></td>
							<td>
								<button type="button" class="lmz-status lmz-action-btn <?php echo $it['ok']
        	? 'is-ok'
        	: 'is-wait'; ?>" data-route="expense_realize" data-id="<?php echo esc_attr(
	$r['id']
); ?>" aria-pressed="<?php echo $it['ok'] ? 'true' : 'false'; ?>" title="<?php echo $it['ok']
	? 'محقق شده، برای برگرداندن به «در انتظار» بزنید'
	: 'در انتظار، برای تأیید و منظور شدن در حساب‌ها بزنید'; ?>">
									<?php echo $it['ok'] ? $i('check-circle', 14) . '<span>محقق شده</span>' : $i('clock', 14) . '<span>در انتظار</span>'; ?>
								</button>
							</td>
							<td class="lmz-actions">
								<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-txn-form" data-json="<?php echo esc_attr(
        	$json
        ); ?>" aria-label="ویرایش" title="ویرایش"><?php echo $i('edit', 15); ?></button>
								<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="expense_delete" data-id="<?php echo esc_attr(
        	$r['id']
        ); ?>" data-confirm="<?php echo esc_attr(
	$is_auto
		? 'این هزینه خودکار از تسویه‌ی درگاه ساخته شده؛ با ویرایش دوباره‌ی آن تسویه دوباره ساخته می‌شود. حذف شود؟'
		: 'این هزینه حذف شود؟'
); ?>" aria-label="حذف" title="حذف"><?php echo $i('trash', 15); ?></button>
							</td>
						</tr>
					<?php
    	elseif ('salary' === $kind):

    		$who = $names[(int) $r['personnel_id']] ?? '-';
    		$pj = wp_json_encode([
    			'id' => (int) $r['id'],
    			'kind' => 'salary',
    			'personnel_id' => (int) $r['personnel_id'],
    			'sal_jy' => (int) $r['jalali_year'],
    			'sal_jm' => (int) $r['jalali_month'],
    			'date' => $r['pay_date'] ? Lemomiz_FD_Jalali::to_shamsi_string($r['pay_date'], false) : '',
    			'amount' => (float) $r['amount'],
    			'account_id' => $r['account_id'] ? (int) $r['account_id'] : '',
    			'to_account_id' => !empty($r['to_account_id']) ? (int) $r['to_account_id'] : '',
    			'note' => (string) $r['note']
    		]);
    		?>
						<tr class="lmz-sf-row lmz-row-ok" data-pm="salary" data-st="ok" data-cat="salary" data-total="<?php echo esc_attr(
      	(float) $r['amount']
      ); ?>" data-ts="<?php echo esc_attr($ts); ?>" data-q="<?php echo esc_attr($q_of([$who, 'حقوق', $r['note']])); ?>">
							<td><?php echo esc_html($r['pay_date'] ? Lemomiz_FD_Jalali::to_shamsi_string($r['pay_date']) : '-'); ?></td>
							<td><span class="lmz-chip <?php echo esc_attr($k[1]); ?>"><?php echo $i($k[2], 12); ?> <?php echo esc_html(
 	$k[0]
 ); ?></span></td>
							<td><b><?php echo esc_html($who); ?></b><br><small class="lmz-muted">حقوق <?php echo esc_html(
	Lemomiz_FD_Jalali::$months[max(1, min(12, (int) $r['jalali_month']))] . ' ' . $fa($r['jalali_year'])
); ?></small></td>
							<td><?php
       echo esc_html($categories['salary'] ?? 'حقوق و دستمزد');
       echo !empty($r['to_account_id'])
       	? '<br><small class="lmz-muted">به ' . $acc_l($r['to_account_id']) . '</small>'
       	: '';
       ?></td>
							<td><b><?php echo esc_html($money($r['amount'])); ?></b></td>
							<td><?php echo $acc_l($r['account_id']); ?></td>
							<td><span class="lmz-status is-ok is-static"><?php echo $i('check-circle', 14); ?><span>پرداخت شد</span></span></td>
							<td class="lmz-actions">
								<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-txn-form" data-json="<?php echo esc_attr(
        	$pj
        ); ?>" aria-label="ویرایش پرداخت حقوق" title="ویرایش"><?php echo $i('edit', 15); ?></button>
								<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="personnel_pay_delete" data-id="<?php echo esc_attr(
        	$r['id']
        ); ?>" data-confirm="این پرداخت حقوق حذف شود؟" aria-label="حذف" title="حذف"><?php echo $i(
	'trash',
	15
); ?></button>
							</td>
						</tr>
					<?php
    	elseif ('installment' === $kind):

    		$due_l = Lemomiz_FD_Jalali::to_shamsi_string($r['due_date']);
    		$ln = $r['lender_name'] ? $r['lender_name'] : ($r['loan_type'] ? $r['loan_type'] : 'تعهد');
    		$of = (int) $r['repayment_months'] > 0 ? ' از ' . $fa((int) $r['repayment_months']) : '';
    		$st = $it['ok'] ? 'ok' : 'pending';
    		?>
						<tr class="lmz-sf-row lmz-row-mirror <?php echo $it['ok']
      	? 'lmz-row-ok'
      	: 'lmz-row-pending'; ?>" data-pm="installment" data-st="<?php echo esc_attr(
	$st
); ?>" data-cat="installment" data-total="<?php echo esc_attr((float) $r['amount']); ?>" data-ts="<?php echo esc_attr(
	$ts
); ?>" data-q="<?php echo esc_attr($q_of([$ln, $r['loan_type'], 'قسط', $r['note']])); ?>">
							<td><?php
       echo esc_html($it['ok'] && $r['paid_date'] ? Lemomiz_FD_Jalali::to_shamsi_string($r['paid_date']) : $due_l);
       echo $it['ok'] &&
       $r['paid_date'] &&
       substr((string) $r['paid_date'], 0, 10) !== substr((string) $r['due_date'], 0, 10)
       	? '<br><small class="lmz-muted">سررسید ' . esc_html($due_l) . '</small>'
       	: '';
       ?></td>
							<td><span class="lmz-chip <?php echo esc_attr($k[1]); ?>"><?php echo $i($k[2], 12); ?> <?php echo esc_html(
 	$k[0]
 ); ?></span></td>
							<td><b><?php echo esc_html($ln); ?></b><br><small class="lmz-muted"><?php echo esc_html(
	'قسط ' . $fa((int) $r['installment_no']) . $of
); ?></small></td>
							<td><?php echo esc_html(
       	$r['loan_type'] ? $r['loan_type'] : 'اقساط و تعهدات'
       ); ?><br><span class="lmz-mirror-tag">از بخش تعهدات</span></td>
							<td><b><?php echo esc_html(
       	$money($it['ok'] && (float) $r['paid_amount'] > 0 ? $r['paid_amount'] : $r['amount'])
       ); ?></b></td>
							<td><?php echo $acc_l($it['ok'] ? $r['account_id'] ?? 0 : $r['loan_account'] ?? 0); ?></td>
							<td>
								<?php if ($it['ok']): ?>
									<span class="lmz-status is-ok is-static"><?php echo $i('check-circle', 14); ?><span>پرداخت شد</span></span>
								<?php elseif (!empty($r['overdue'])): ?>
									<span class="lmz-status is-overdue is-static"><?php echo $i('alert', 14); ?><span>سررسید گذشته</span></span>
								<?php else: ?>
									<span class="lmz-status is-wait is-static"><?php echo $i('clock', 14); ?><span>در انتظار</span></span>
								<?php endif; ?>
							</td>
							<td class="lmz-actions">
								<a class="lmz-icon-btn" href="<?php echo esc_url(
        	$loans_u . '#lmz-inst-' . (int) $r['id']
        ); ?>" aria-label="مدیریت این قسط در تعهدات و اقساط" title="ویرایش و پرداخت در «تعهدات و اقساط»"><?php echo $i(
	'external',
	15
); ?></a>
							</td>
						</tr>
					<?php
    	else:

    		$tj = wp_json_encode([
    			'id' => (int) $r['id'],
    			'kind' => 'transfer',
    			'title' => (string) $r['title'],
    			'date' => Lemomiz_FD_Jalali::to_shamsi_string($r['tx_date'], false),
    			'account_id' => (int) $r['account_id'],
    			'to_account_id' => $r['to_account_id'] ? (int) $r['to_account_id'] : '',
    			'amount' => (float) $r['amount'],
    			'note' => (string) $r['note']
    		]);
    		$from = $acc_all[(int) $r['account_id']] ?? '-';
    		$to = $r['to_account_id'] ? $acc_all[(int) $r['to_account_id']] ?? '-' : '-';
    		?>
						<tr class="lmz-sf-row lmz-row-ok lmz-row-neutral" data-pm="transfer" data-st="ok" data-cat="transfer" data-total="<?php echo esc_attr(
      	(float) $r['amount']
      ); ?>" data-ts="<?php echo esc_attr($ts); ?>" data-q="<?php echo esc_attr(
	$q_of([$r['title'], $from, $to, $r['note']])
); ?>">
							<td><?php echo esc_html(Lemomiz_FD_Jalali::to_shamsi_string($r['tx_date'])); ?></td>
							<td><span class="lmz-chip <?php echo esc_attr($k[1]); ?>"><?php echo $i($k[2], 12); ?> <?php echo esc_html(
 	$k[0]
 ); ?></span></td>
							<td><b><?php echo esc_html($r['title'] ? $r['title'] : 'انتقال پول'); ?></b></td>
							<td><?php echo 'به ' . Lemomiz_FD_Finspace::account_html($r['to_account_id']); ?></td>
							<td><b><?php echo esc_html($money($r['amount'])); ?></b></td>
							<td><?php echo Lemomiz_FD_Finspace::account_html($r['account_id']); ?></td>
							<td><span class="lmz-status is-done is-static"><?php echo $i('check', 14); ?><span>انجام شد</span></span></td>
							<td class="lmz-actions">
								<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-txn-form" data-json="<?php echo esc_attr(
        	$tj
        ); ?>" aria-label="ویرایش انتقال" title="ویرایش"><?php echo $i('edit', 15); ?></button>
								<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="fin_tx_delete" data-id="<?php echo esc_attr(
        	$r['id']
        ); ?>" data-confirm="این انتقال حذف شود؟" aria-label="حذف" title="حذف"><?php echo $i('trash', 15); ?></button>
							</td>
						</tr>
					<?php
    	endif;
    	?>
				<?php
    endforeach; ?>
				</tbody>
			</table>
			</div>
			<p class="lmz-muted lmz-sf-empty" hidden>ردیفی با این فیلترها پیدا نشد.</p>
			<div class="lmz-sf-more-wrap"><button type="button" class="lmz-btn lmz-btn-light lmz-sf-more" hidden>نمایش بیشتر</button></div>
		<?php endif; ?>
	</div>
</div>

<!--lmz-shared:bottom-->
<?php if ((int) $jm === (int) $ctx['jm']):
	$chart = [
		'type' => 'bar',
		'labels' => array_values(Lemomiz_FD_Jalali::$months),
		'stacked' => true,
		'currency' => $cur,
		'datasets' => [
			['label' => 'هزینه‌ها', 'data' => array_values(array_map('round', $py['m_exp'])), 'color' => '#dc2626'],
			['label' => 'حقوق', 'data' => array_values(array_map('round', $py['m_sal'])), 'color' => '#d97706'],
			['label' => 'اقساط', 'data' => array_values(array_map('round', $py['m_inst'])), 'color' => '#7c3aed']
		]
	]; ?>
<div class="lmz-panel">
	<div class="lmz-panel-head"><h3>نمودار پرداخت‌ها و هزینه‌های سال <?php echo esc_html($fa($jy)); ?></h3></div>
	<div class="lmz-chart-box"><canvas data-lmz-chart="<?php echo esc_attr(
 	wp_json_encode($chart)
 ); ?>" aria-label="نمودار ماهانه‌ی هزینه‌ها، حقوق و اقساط" role="img"></canvas></div>
</div>
<?php
endif; ?>
<!--/lmz-shared-->
<?php if ((int) $jm === (int) $ctx['jm']) {
	include LEMOMIZ_FD_DIR . 'templates/partials/popup-txn.php';
} ?>
<!--lmz-shared:foot-->
<p class="lmz-note">همه‌ی پول‌های خروجی با یک دکمه‌ی «ثبت تراکنش» ثبت می‌شوند: <b>هزینه</b> (با دسته‌ی دلخواه)، <b>حقوق و دستمزد</b> (با انتخاب فرد و حسابی که حقوق به آن واریز می‌شود) و <b>انتقال پول</b> بین دو حساب. قسط‌های تعهدات هم به‌صورت خودکار (فقط‌خواندنی) در ماه سررسیدشان می‌آیند؛ قسط آینده «در انتظار» است و ساخت، ویرایش و پرداختش در بخش «تعهدات و اقساط» انجام می‌شود. اگر در فرم هزینه، دسته‌ی «حقوق و دستمزد کارکنان» را انتخاب کنید، فرم خودش به حالت حقوق می‌رود.</p>
<p class="lmz-note">حقوقی که به حساب شخصی یک موسس واریز می‌شود، مانده‌ی آن حساب را بالا می‌برد و از طلب حقوقش کم می‌کند؛ پس اگر بعداً از همان حساب هزینه‌ای برای کسب‌وکار بدهد، تراز فضاها درست می‌ماند. هزینه‌ی «در انتظار» تا وقتی محقق نشود در سود و زیان و مانده‌ی حساب‌ها حساب نمی‌شود؛ برای تأیید، روی وضعیتش در فهرست بزنید.</p>
<!--/lmz-shared-->
