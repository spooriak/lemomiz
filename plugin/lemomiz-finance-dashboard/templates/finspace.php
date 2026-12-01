<?php
if (!defined('ABSPATH')) {
	exit();
}
$cur = Lemomiz_FD_Settings::get('currency_label', 'تومان');
$fa = ['Lemomiz_FD_Jalali', 'to_persian_digits'];
$ic = function ($n, $s = 16) {
	return Lemomiz_FD_UI::icon($n, $s);
};
$money = function ($v) {
	$v = (float) $v;
	return ($v < 0 ? '−' : '') . Lemomiz_FD_Jalali::money(abs($v));
};
$biz_id = Lemomiz_FD_Finspace::business_space_id();
$def_acc = Lemomiz_FD_Finspace::default_account_id();
$debts = Lemomiz_FD_Finspace::space_debts();
$ac_types = Lemomiz_FD_Finspace::account_types();
$spaces = Lemomiz_FD_Finspace::spaces();
$accounts = Lemomiz_FD_Finspace::accounts();
$balances = Lemomiz_FD_Finspace::balances();
$acc_use = Lemomiz_FD_Finspace::account_usage();
$roles = Lemomiz_FD_Personnel::roles();
$people = Lemomiz_FD_Personnel::all();
[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
$sel_acc = isset($_GET['acc']) ? absint(wp_unslash($_GET['acc'])) : 0;
$sp_map = [];
foreach ($spaces as $sp) {
	$sp_map[(int) $sp['id']] = $sp;
}
$by_space = [];
$acc_by_id = [];
foreach ($accounts as $a) {
	$by_space[(int) $a['space_id']][] = $a;
	$acc_by_id[(int) $a['id']] = $a;
}
if ($sel_acc && !isset($acc_by_id[$sel_acc])) {
	$sel_acc = 0;
}
$space_total = function ($sid) use ($by_space, $balances) {
	$t = 0.0;
	foreach ($by_space[$sid] ?? [] as $a) {
		if ((int) $a['is_active']) {
			$t += isset($balances[(int) $a['id']]) ? (float) $balances[(int) $a['id']]['balance'] : 0;
		}
	}
	return $t;
};
$biz_total = $space_total($biz_id);
$sum_owed = 0.0;
$sum_due = 0.0;
foreach ($debts as $d) {
	$v = (float) $d['debt'];
	if ($v > 0) {
		$sum_owed += $v;
	} else {
		$sum_due += abs($v);
	}
}
$members = [];
$timelines = [];
$sum_sal = 0.0;
foreach ($people as $p) {
	$members[] = $p;
	$timelines[(int) $p['id']] = Lemomiz_FD_Finspace::salary_timeline($p);
	$sum_sal += (float) $timelines[(int) $p['id']]['totals']['due'];
}
$sd = function ($d) {
	return $d && '0000-00-00' !== $d ? Lemomiz_FD_Jalali::to_shamsi_string($d, false) : '';
};
$acc_row = function ($a) use ($balances, $ac_types, $money, $cur, $ic, $sel_acc, $def_acc, $acc_use, $sp_map) {
	$aid = (int) $a['id'];
	$bl = isset($balances[$aid]) ? $balances[$aid] : ['opening' => 0, 'in' => 0, 'out' => 0, 'balance' => 0];
	$aj = wp_json_encode([
		'id' => $aid,
		'space_id' => (int) $a['space_id'],
		'name' => $a['name'],
		'account_type' => $a['account_type'],
		'bank_name' => (string) $a['bank_name'],
		'opening_balance' => (float) $a['opening_balance'],
		'opening_date' =>
			$a['opening_date'] && '0000-00-00' !== substr((string) $a['opening_date'], 0, 10)
				? Lemomiz_FD_Jalali::to_shamsi_string($a['opening_date'], false)
				: '',
		'is_active' => (int) $a['is_active'],
		'note' => (string) $a['note']
	]);
	$qj = wp_json_encode(['id' => 0, 'account_id' => $aid, 'tx_type' => 'deposit']);
	$mj = wp_json_encode([
		'id' => $aid,
		'to_space_id' => '',
		'from_space' => (int) $a['space_id'],
		'acc_name' => (string) $a['name'],
		'from_name' => isset($sp_map[(int) $a['space_id']]) ? (string) $sp_map[(int) $a['space_id']]['name'] : '',
		'balance' => $money($bl['balance']),
		'use' => $acc_use[$aid] ?? new stdClass()
	]);
	$url = Lemomiz_FD_Admin_App::view_url('finspace', null, null, ['acc' => $aid]) . '#lmz-ledger';
	$is_d = $aid === (int) $def_acc;
	ob_start();
	?>
	<div class="lmz-acc-row <?php echo $sel_acc === $aid ? 'is-selected' : ''; ?> <?php echo $a['is_active']
 	? ''
 	: 'lmz-row-muted'; ?>">
		<span class="lmz-acc-ico"><?php echo $ic('cash' === $a['account_type'] ? 'wallet' : 'bank', 16); ?></span>
		<span class="lmz-acc-meta">
			<b><?php
   echo esc_html($a['name']);
   if (
   	$is_d
   ): ?> <span class="lmz-chip lmz-chip-brand" title="فروش و هزینه‌ها به‌طور پیش‌فرض با این حساب ثبت می‌شوند">پیش‌فرض</span><?php endif;
   ?></b>
			<small><?php echo esc_html(
   	trim(
   		($ac_types[$a['account_type']] ?? $a['account_type']) .
   			($a['bank_name'] ? ' · ' . $a['bank_name'] : '') .
   			($a['is_active'] ? '' : ' · غیرفعال')
   	)
   ); ?></small>
		</span>
		<span class="lmz-acc-amt <?php echo $bl['balance'] < 0 ? 'lmz-neg' : ''; ?>" title="<?php echo esc_attr(
	'اول دوره ' .
		Lemomiz_FD_Jalali::money($bl['opening']) .
		' · ورودی ' .
		Lemomiz_FD_Jalali::money($bl['in']) .
		' · خروجی ' .
		Lemomiz_FD_Jalali::money($bl['out'])
); ?>"><?php echo esc_html($money($bl['balance'])); ?> <small><?php echo esc_html($cur); ?></small></span>
		<span class="lmz-acc-actions">
			<a class="lmz-icon-btn" href="<?php echo esc_url($url); ?>" title="گردش حساب" aria-label="گردش حساب <?php echo esc_attr(
	$a['name']
); ?>"><?php echo $ic('list', 15); ?></a>
			<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-ftx-form" data-json="<?php echo esc_attr(
   	$qj
   ); ?>" title="واریز / برداشت / انتقال" aria-label="تراکنش برای این حساب"><?php echo $ic('transfer', 15); ?></button>
			<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-move-form" data-json="<?php echo esc_attr(
   	$mj
   ); ?>" title="انتقال حساب به عضو دیگر یا کسب‌وکار" aria-label="انتقال حساب <?php echo esc_attr(
	$a['name']
); ?>"><?php echo $ic('move', 15); ?></button>
			<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-account-form" data-json="<?php echo esc_attr(
   	$aj
   ); ?>" title="ویرایش حساب" aria-label="ویرایش حساب"><?php echo $ic('edit', 15); ?></button>
			<?php if (!$is_d): ?>
				<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="fin_account_delete" data-id="<?php echo esc_attr(
    	$aid
    ); ?>" data-confirm="این حساب حذف شود؟ اگر در تراکنشی استفاده شده باشد، به‌جای حذف غیرفعال می‌شود." title="حذف حساب" aria-label="حذف حساب"><?php echo $ic(
	'trash',
	15
); ?></button>
			<?php endif; ?>
		</span>
	</div>
	<?php return ob_get_clean();
};
?>

<div class="lmz-section-bar">
	<h3 class="lmz-section-title">اعضا و حساب‌ها <?php echo Lemomiz_FD_UI::info(
 	'کسب‌وکار یک فضای ثابت با یک حساب پیش‌فرض دارد. هر عضو (موسس، پرسنل یا همکار) هم یک فضای مالی هم‌نام خودش دارد که حساب‌هایش داخل آن است؛ حقوق و نقش هر عضو هم همین‌جا تعیین می‌شود.'
 ); ?></h3>
	<div class="lmz-bar-actions">
		<button type="button" class="lmz-btn lmz-btn-light" data-lmz-open="#lmz-pop-salgrid"><?php echo $ic(
  	'calendar',
  	15
  ); ?> حقوق سالانه</button>
		<button type="button" class="lmz-btn lmz-btn-light" data-lmz-open="#lmz-pop-ftx"><?php echo $ic(
  	'transfer',
  	15
  ); ?> واریز / انتقال</button>
		<button type="button" class="lmz-btn" data-lmz-open="#lmz-pop-person"><?php echo $ic('plus'); ?> عضو جدید</button>
	</div>
</div>

<div class="lmz-kpi-row lmz-kpi-row-4">
	<div class="lmz-kpi lmz-kpi-brand"><span class="lmz-kpi-ico"><?php echo $ic(
 	'store',
 	18
 ); ?></span><div><span class="lmz-kpi-label">موجودی کسب‌وکار</span><b class="lmz-kpi-value <?php echo $biz_total < 0
	? 'lmz-neg'
	: ''; ?>"><?php echo esc_html($money($biz_total)); ?> <small><?php echo esc_html($cur); ?></small></b></div></div>
	<div class="lmz-kpi lmz-kpi-salary"><span class="lmz-kpi-ico"><?php echo $ic(
 	'clock',
 	18
 ); ?></span><div><span class="lmz-kpi-label">حقوق پرداخت‌نشده <?php echo Lemomiz_FD_UI::info(
	'جمع حقوق تعلق‌گرفته‌ی همه‌ی اعضا (از ماه شروع همکاری تا این ماه) منهای آنچه با تراکنش حقوق یا واریزهای کسب‌وکار به حسابشان تسویه شده است.'
); ?></span><b class="lmz-kpi-value"><?php echo esc_html($money($sum_sal)); ?> <small><?php echo esc_html(
 	$cur
 ); ?></small></b></div></div>
	<div class="lmz-kpi lmz-kpi-expense"><span class="lmz-kpi-ico"><?php echo $ic(
 	'trend-down',
 	18
 ); ?></span><div><span class="lmz-kpi-label">بدهی کسب‌وکار به اعضا</span><b class="lmz-kpi-value"><?php echo esc_html(
	$money($sum_owed)
); ?> <small><?php echo esc_html($cur); ?></small></b></div></div>
	<div class="lmz-kpi lmz-kpi-transfer"><span class="lmz-kpi-ico"><?php echo $ic(
 	'wallet',
 	18
 ); ?></span><div><span class="lmz-kpi-label">بدهی اعضا به کسب‌وکار</span><b class="lmz-kpi-value"><?php echo esc_html(
	$money($sum_due)
); ?> <small><?php echo esc_html($cur); ?></small></b></div></div>
</div>

<?php if ($biz_id && isset($sp_map[$biz_id])):

	$bsp = $sp_map[$biz_id];
	$bj = wp_json_encode(['id' => $biz_id, 'name' => $bsp['name'], 'note' => (string) $bsp['note'], 'is_active' => 1]);
	?>
<section class="lmz-panel lmz-member lmz-member-biz" id="lmz-space-<?php echo esc_attr($biz_id); ?>">
	<header class="lmz-member-head">
		<span class="lmz-avatar lmz-avatar-biz"><?php echo $ic('store', 20); ?></span>
		<div class="lmz-member-title">
			<h3><?php echo esc_html($bsp['name']); ?></h3>
			<small>فضای ثابت کسب‌وکار · فروش و هزینه‌ها این‌جا ثبت می‌شوند</small>
		</div>
		<div class="lmz-member-total"><span>موجودی</span><b class="<?php echo $biz_total < 0
  	? 'lmz-neg'
  	: ''; ?>"><?php echo esc_html($money($biz_total)); ?></b></div>
		<div class="lmz-actions">
			<button type="button" class="lmz-btn lmz-btn-light lmz-btn-sm lmz-edit" data-target="#lmz-account-form" data-json="<?php echo esc_attr(
   	wp_json_encode(['id' => 0, 'space_id' => $biz_id, 'is_active' => 1])
   ); ?>"><?php echo $ic('plus', 14); ?> حساب</button>
			<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-space-form" data-json="<?php echo esc_attr(
   	$bj
   ); ?>" title="تغییر نام" aria-label="تغییر نام فضای کسب‌وکار"><?php echo $ic('edit', 15); ?></button>
		</div>
	</header>
	<div class="lmz-acc-list">
		<?php foreach ($by_space[$biz_id] ?? [] as $a): ?>
			<?php echo $acc_row($a); ?>
		<?php endforeach; ?>
	</div>
</section>
<?php
endif; ?>

<div class="lmz-member-grid">
<?php if (empty($members)): ?>
	<div class="lmz-panel lmz-empty"><?php echo $ic(
 	'users',
 	30
 ); ?><p>هنوز عضوی ثبت نشده است. موسسان و پرسنل را اضافه کنید تا هر کدام فضای مالی خودشان را داشته باشند.</p><button type="button" class="lmz-btn" data-lmz-open="#lmz-pop-person"><?php echo $ic(
	'plus'
); ?> عضو جدید</button></div>
<?php endif; ?>
<?php foreach ($members as $p):

	$pid = (int) $p['id'];
	$sid = (int) ($p['space_id'] ?? 0);
	$d = $debts[$sid] ?? null;
	$tot = $sid ? $space_total($sid) : 0.0;
	$sal_m = (float) Lemomiz_FD_Personnel::salary_for($p, $cy, $cm);
	$tl = $timelines[$pid];
	$unpd = (float) $tl['totals']['due'];
	$nmon = (int) $tl['totals']['unpaid_months'];
	$first = null;
	foreach ($tl['months'] as $tm) {
		if ($tm['due'] > 0.5) {
			$first = $tm;
			break;
		}
	}
	$pos = $d ? (float) $d['debt'] : 0.0;
	$pj = wp_json_encode([
		'id' => $pid,
		'full_name' => $p['full_name'],
		'role' => (string) $p['role'],
		'monthly_salary' => (float) $p['monthly_salary'],
		'space_id' => $sid ? $sid : 'new',
		'start_date' => $sd($p['start_date']),
		'end_date' => $sd($p['end_date']),
		'is_active' => (int) $p['is_active'],
		'note' => (string) $p['note']
	]);
	$payj = wp_json_encode([
		'id' => 0,
		'kind' => 'salary',
		'personnel_id' => $pid,
		'amount' => $first ? round($first['due'], 1) : $sal_m,
		'sal_jm' => $first ? (int) $first['jm'] : (int) $cm,
		'sal_jy' => $first ? (int) $first['jy'] : (int) $cy
	]);
	$init = function_exists('mb_substr')
		? mb_substr(trim((string) $p['full_name']), 0, 1)
		: substr(trim((string) $p['full_name']), 0, 1);
	$breakdown = $d
		? sprintf(
			'حقوق تعلق‌گرفته %1$s · تسویه‌شده بابت حقوق %2$s · هزینه/انتقال برای کسب‌وکار %3$s · دریافتی از کسب‌وکار (حقوق، انتقال، واریز فروش) %4$s · برداشت شخصی %5$s',
			Lemomiz_FD_Jalali::money($d['salary']),
			Lemomiz_FD_Jalali::money($d['salary_paid']),
			Lemomiz_FD_Jalali::money($d['paid'] + $d['to_biz']),
			Lemomiz_FD_Jalali::money($d['from_biz'] + $d['gw']),
			Lemomiz_FD_Jalali::money($d['withdrawal'])
		)
		: '';
	?>
	<section class="lmz-panel lmz-member <?php echo $p['is_active']
 	? ''
 	: 'is-inactive'; ?>" id="lmz-space-<?php echo esc_attr($sid); ?>">
		<header class="lmz-member-head">
			<span class="lmz-avatar" aria-hidden="true"><?php echo esc_html($init); ?></span>
			<div class="lmz-member-title">
				<h3><?php echo esc_html($p['full_name']); ?></h3>
				<small><?php
    echo esc_html($p['role'] ? $p['role'] : 'بدون نقش');
    echo $p['is_active'] ? '' : ' · غیرفعال';
    echo $sal_m > 0 ? ' · حقوق ' . esc_html(Lemomiz_FD_UI::millions_label($sal_m)) : '';
    ?></small>
			</div>
			<div class="lmz-actions">
				<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-person-form" data-json="<?php echo esc_attr(
    	$pj
    ); ?>" title="ویرایش عضو" aria-label="ویرایش <?php echo esc_attr($p['full_name']); ?>"><?php echo $ic(
	'edit',
	15
); ?></button>
				<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="personnel_delete" data-id="<?php echo esc_attr(
    	$pid
    ); ?>" data-confirm="این عضو حذف شود؟ پرداخت‌های حقوقش حذف می‌شود؛ حساب‌هایی که گردش دارند غیرفعال می‌مانند. (برای حفظ سابقه بهتر است غیرفعالش کنید.)" title="حذف عضو" aria-label="حذف <?php echo esc_attr(
	$p['full_name']
); ?>"><?php echo $ic('trash', 15); ?></button>
			</div>
		</header>

		<div class="lmz-settle">
			<div class="lmz-settle-cell">
				<span>موجودی حساب‌ها</span>
				<b class="<?php echo $tot < 0 ? 'lmz-neg' : ''; ?>"><?php echo esc_html($money($tot)); ?></b>
			</div>
			<div class="lmz-settle-cell <?php echo $unpd > 0 ? 'is-warn' : ''; ?>">
				<span>طلب حقوق<?php echo $nmon > 0 ? ' (' . esc_html(call_user_func($fa, $nmon)) . ' ماه)' : ''; ?></span>
				<b><?php echo $unpd > 0 ? esc_html($money($unpd)) : '-'; ?></b>
			</div>
			<div class="lmz-settle-cell lmz-settle-pos <?php echo abs($pos) < 0.5
   	? 'is-even'
   	: ($pos > 0
   		? 'is-owed'
   		: 'is-due'); ?>">
				<span><?php echo abs($pos) < 0.5
    	? 'وضعیت با کسب‌وکار'
    	: ($pos > 0
    		? 'کسب‌وکار بدهکار است'
    		: 'عضو بدهکار است'); ?> <?php echo Lemomiz_FD_UI::info($breakdown); ?></span>
				<b><?php echo abs($pos) < 0.5 ? 'تسویه' : esc_html($money(abs($pos))); ?></b>
			</div>
		</div>

		<div class="lmz-acc-list">
			<?php if (empty($by_space[$sid])): ?>
				<p class="lmz-muted lmz-tiny">حسابی ندارد.</p>
			<?php else: ?>
				<?php foreach ($by_space[$sid] as $a): ?>
					<?php echo $acc_row($a); ?>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<footer class="lmz-member-foot">
			<button type="button" class="lmz-btn lmz-btn-sm lmz-edit" data-target="#lmz-txn-form" data-json="<?php echo esc_attr(
   	$payj
   ); ?>"><?php echo $ic('user', 14); ?> پرداخت حقوق</button>
			<?php if ($pos < -0.5 && $sid && !empty($by_space[$sid]) && $def_acc): ?>
				<button type="button" class="lmz-btn lmz-btn-light lmz-btn-sm lmz-edit" data-target="#lmz-ftx-form" data-json="<?php echo esc_attr(
    	wp_json_encode([
    		'id' => 0,
    		'tx_type' => 'transfer',
    		'account_id' => (int) $by_space[$sid][0]['id'],
    		'to_account_id' => $def_acc,
    		'amount' => round(abs($pos), 1),
    		'title' => 'تسویه‌ی بدهی ' . $p['full_name'] . ' به کسب‌وکار'
    	])
    ); ?>"><?php echo $ic('transfer', 14); ?> تسویه به کسب‌وکار</button>
			<?php elseif ($pos > 0.5 && $sid && !empty($by_space[$sid]) && $def_acc): ?>
				<button type="button" class="lmz-btn lmz-btn-light lmz-btn-sm lmz-edit" data-target="#lmz-ftx-form" data-json="<?php echo esc_attr(
    	wp_json_encode([
    		'id' => 0,
    		'tx_type' => 'transfer',
    		'account_id' => $def_acc,
    		'to_account_id' => (int) $by_space[$sid][0]['id'],
    		'amount' => round($pos, 1),
    		'title' => 'تسویه‌ی بدهی کسب‌وکار به ' . $p['full_name']
    	])
    ); ?>"><?php echo $ic('transfer', 14); ?> تسویه با انتقال</button>
			<?php endif; ?>
			<?php if (!empty($tl['months'])): ?>
				<button type="button" class="lmz-btn lmz-btn-light lmz-btn-sm" data-lmz-open="#lmz-pop-salhist-<?php echo esc_attr(
    	$pid
    ); ?>"><?php echo $ic('chart', 14); ?> سابقه‌ی حقوق</button>
			<?php endif; ?>
			<?php if ($sid): ?>
				<button type="button" class="lmz-btn lmz-btn-ghost lmz-btn-sm lmz-edit" data-target="#lmz-account-form" data-json="<?php echo esc_attr(
    	wp_json_encode(['id' => 0, 'space_id' => $sid, 'is_active' => 1])
    ); ?>"><?php echo $ic('plus', 14); ?> حساب</button>
			<?php endif; ?>
		</footer>
	</section>
<?php
endforeach; ?>
</div>

<?php if ($sel_acc):

	$ledger = Lemomiz_FD_Finspace::ledger($sel_acc);
	$run = isset($balances[$sel_acc]) ? (float) $balances[$sel_acc]['balance'] : 0.0;
	?>
<div class="lmz-panel" id="lmz-ledger">
	<div class="lmz-panel-head"><h3>گردش حساب: <?php echo esc_html(
 	Lemomiz_FD_Finspace::account_label($sel_acc)
 ); ?></h3><a class="lmz-btn lmz-btn-ghost lmz-btn-sm" href="<?php echo esc_url(
	Lemomiz_FD_Admin_App::view_url('finspace')
); ?>">بستن</a></div>
	<?php if (empty($ledger)): ?>
		<p class="lmz-muted">برای این حساب هنوز گردشی ثبت نشده است. مانده: <?php echo esc_html(
  	$money($run)
  ); ?> <?php echo esc_html($cur); ?></p>
	<?php else: ?>
		<div class="lmz-table-scroll">
		<table class="lmz-table lmz-table-sm">
			<thead><tr><th>تاریخ</th><th>نوع</th><th>شرح</th><th>ورودی</th><th>خروجی</th><th>مانده پس از گردش</th><th></th></tr></thead>
			<tbody>
			<?php foreach ($ledger as $lr):

   	$after = $run;
   	$run -= (float) $lr['in'] - (float) $lr['out'];
   	?>
				<tr>
					<td><?php echo esc_html($lr['date'] ? Lemomiz_FD_Jalali::to_shamsi_string($lr['date']) : '-'); ?></td>
					<td><span class="lmz-chip <?php echo $lr['tx_id'] ? 'lmz-chip-muted' : 'lmz-chip-auto'; ?>"><?php echo esc_html(
	$lr['kind']
); ?></span></td>
					<td class="lmz-note-cell"><?php
     echo esc_html($lr['title']);
     $lr_pl =
     	$lr['tx_id'] && !empty($lr['json']['purpose'])
     		? Lemomiz_FD_Finspace::tx_purpose_label($lr['json']['tx_type'], $lr['json']['purpose'])
     		: '';
     if ('' !== $lr_pl): ?> <span class="lmz-chip lmz-chip-muted lmz-ftx-purpose-chip">بابت: <?php echo esc_html(
 	$lr_pl
 ); ?></span><?php endif;
     ?></td>
					<td><?php echo $lr['in'] > 0
     	? '<span class="lmz-pos">' . esc_html(Lemomiz_FD_Jalali::money($lr['in'])) . '</span>'
     	: '-'; ?></td>
					<td><?php echo $lr['out'] > 0
     	? '<span class="lmz-neg">' . esc_html(Lemomiz_FD_Jalali::money($lr['out'])) . '</span>'
     	: '-'; ?></td>
					<td><b class="<?php echo $after < 0 ? 'lmz-neg' : ''; ?>"><?php echo esc_html($money($after)); ?></b></td>
					<td class="lmz-actions">
						<?php if ($lr['tx_id'] && !empty($lr['json'])):

      	$t = $lr['json'];
      	$tj = wp_json_encode([
      		'id' => (int) $t['id'],
      		'tx_type' => $t['tx_type'],
      		'tx_date' => Lemomiz_FD_Jalali::to_shamsi_string($t['tx_date'], false),
      		'account_id' => (int) $t['account_id'],
      		'to_account_id' => $t['to_account_id'] ? (int) $t['to_account_id'] : '',
      		'amount' => (float) $t['amount'],
      		'title' => (string) $t['title'],
      		'note' => (string) $t['note'],
      		'purpose' => (string) ($t['purpose'] ?? ''),
      		'person_id' => !empty($t['person_id']) ? (int) $t['person_id'] : '',
      		'loan_id' => !empty($t['loan_id']) ? (int) $t['loan_id'] : ''
      	]);
      	?>
							<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-ftx-form" data-json="<?php echo esc_attr(
       	$tj
       ); ?>" aria-label="ویرایش" title="ویرایش"><?php echo $ic('edit', 15); ?></button>
							<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="fin_tx_delete" data-id="<?php echo esc_attr(
       	$t['id']
       ); ?>" aria-label="حذف" title="حذف"><?php echo $ic('trash', 15); ?></button>
						<?php
      else:
      	 ?>
							<span class="lmz-muted lmz-tiny" title="از بخش مربوطه (پرداخت‌ها یا درگاه‌ها) ویرایش می‌شود">خودکار</span>
						<?php
      endif; ?>
					</td>
				</tr>
			<?php
   endforeach; ?>
			<tr class="lmz-row-muted"><td colspan="5">مانده‌ی اول دوره</td><td><b><?php echo esc_html(
   	$money($run)
   ); ?></b></td><td></td></tr>
			</tbody>
		</table>
		</div>
	<?php endif; ?>
</div>
<?php
endif; ?>

<!--lmz-shared:foot-->
<p class="lmz-note"><b>حقوق</b> به دو راه تسویه می‌شود: با «پرداخت حقوق» (تراکنشی که به حساب عضو واریز می‌شود) یا با پولی که از کسب‌وکار به حساب‌های عضو می‌رسد، مثلاً فروشی که به کارت او واریز شده. هر دریافتی اول حقوق معوق را از قدیمی‌ترین ماه صاف می‌کند (فقط نمایشی، بدون ساخت تراکنش)؛ مازادش بدهی عضو به کسب‌وکار است. مثال: حقوق ماهی ۲۰ میلیون از فروردین تا شهریور (۱۲۰ میلیون) و ۲۰۰ میلیون واریز به حساب عضو ← هر شش ماه «تسویه از واریزها» نشان داده می‌شود و ۸۰ میلیون مازاد می‌ماند. جزئیات هر ماه در «سابقه‌ی حقوق» است.</p>
<p class="lmz-note">هزینه‌ای که عضو از حساب خودش برای کسب‌وکار بدهد، طلب او حساب می‌شود. مانده‌ی هر حساب = مانده‌ی اول دوره + ورودی‌ها − خروجی‌ها؛ هزینه‌ها، حقوق و تسویه‌ی درگاه‌ها خودکار در حساب‌ها اثر می‌گذارند.</p>
<!--/lmz-shared-->

<div class="lmz-popup" id="lmz-pop-person" hidden>
	<div class="lmz-popup-card has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-person-title"><?php echo Lemomiz_FD_UI::popup_art(
 	'users'
 ); ?>
		<div class="lmz-popup-head"><h3 id="lmz-pop-person-title">عضو <?php echo Lemomiz_FD_UI::info(
  	'با ثبت عضو، یک فضای مالی هم‌نام او با یک حساب پیش‌فرض ساخته می‌شود؛ مشخصات حساب را بعداً تکمیل کنید.'
  ); ?> <span class="lmz-form-mode"></span></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
		<form id="lmz-person-form" class="lmz-ajax-form lmz-form" data-route="personnel_save">
			<input type="hidden" name="id" value="0">
			<input type="hidden" name="space_id" value="new" data-default="new">
			<div class="lmz-field"><label for="lmz-pf-name">نام و نام خانوادگی *</label><input class="lmz-input" id="lmz-pf-name" type="text" name="full_name" required></div>
			<div class="lmz-field"><label for="lmz-pf-role">نقش</label><select name="role" id="lmz-pf-role"><option value="">بدون نقش</option><?php foreach (
   	$roles
   	as $r
   ): ?><option value="<?php echo esc_attr($r); ?>"><?php echo esc_html(
	$r
); ?></option><?php endforeach; ?></select></div>
			<div class="lmz-field"><label for="lmz-pf-sal">حقوق ماهانه‌ی پیش‌فرض (<?php echo esc_html(
   	$cur
   ); ?>) <?php echo Lemomiz_FD_UI::info(
	'برای عضوی که حقوق نمی‌گیرد صفر بگذارید. حقوق ماه‌های خاص را از «حقوق سالانه» تغییر دهید.'
); ?></label><input class="lmz-input lmz-money" id="lmz-pf-sal" type="text" name="monthly_salary" inputmode="decimal" value="0"></div>
			<div class="lmz-field"><label>وضعیت</label><label class="lmz-check"><input type="checkbox" name="is_active" value="1" checked> فعال</label></div>
			<div class="lmz-field"><label>شروع همکاری</label><input class="lmz-input lmz-date" type="text" name="start_date" autocomplete="off" readonly placeholder="اختیاری"></div>
			<div class="lmz-field"><label>پایان همکاری</label><input class="lmz-input lmz-date" type="text" name="end_date" autocomplete="off" readonly placeholder="خالی = ادامه دارد"></div>
			<div class="lmz-field lmz-field-wide"><label>توضیحات</label><textarea class="lmz-textarea" name="note" rows="2"></textarea></div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn"><?php echo $ic(
   	'check'
   ); ?> ذخیره</button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
		</form>
	</div>
</div>

<div class="lmz-popup" id="lmz-pop-space" hidden>
	<div class="lmz-popup-card has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-space-title"><?php echo Lemomiz_FD_UI::popup_art(
 	'store'
 ); ?>
		<div class="lmz-popup-head"><h3 id="lmz-pop-space-title">نام فضای کسب‌وکار</h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
		<form id="lmz-space-form" class="lmz-ajax-form lmz-form" data-route="fin_space_save">
			<input type="hidden" name="id" value="0">
			<input type="hidden" name="is_active" value="1">
			<div class="lmz-field lmz-field-wide"><label>نام *</label><input class="lmz-input" type="text" name="name" required></div>
			<div class="lmz-field lmz-field-wide"><label>توضیحات</label><textarea class="lmz-textarea" name="note" rows="2"></textarea></div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn">ذخیره</button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
		</form>
	</div>
</div>

<div class="lmz-popup" id="lmz-pop-account" hidden>
	<div class="lmz-popup-card has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-account-title"><?php echo Lemomiz_FD_UI::popup_art(
 	'bank'
 ); ?>
		<div class="lmz-popup-head"><h3 id="lmz-pop-account-title">حساب <span class="lmz-form-mode"></span></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
		<form id="lmz-account-form" class="lmz-ajax-form lmz-form" data-route="fin_account_save">
			<input type="hidden" name="id" value="0">
			<div class="lmz-field"><label>صاحب حساب *</label><select name="space_id" required><option value="">انتخاب</option><?php foreach (
   	$spaces
   	as $sp
   ): ?><option value="<?php echo esc_attr($sp['id']); ?>"><?php echo esc_html(
	$sp['name']
); ?></option><?php endforeach; ?></select></div>
			<div class="lmz-field"><label>نام حساب *</label><input class="lmz-input" type="text" name="name" required placeholder="مثلاً حساب ملت"></div>
			<div class="lmz-field"><label>نوع حساب</label><select name="account_type"><?php foreach (
   	$ac_types
   	as $k => $l
   ): ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html(
	$l
); ?></option><?php endforeach; ?></select></div>
			<div class="lmz-field"><label>بانک / شماره کارت</label><input class="lmz-input" type="text" name="bank_name" placeholder="اختیاری"></div>
			<div class="lmz-field"><label>مانده‌ی اول دوره (<?php echo esc_html(
   	$cur
   ); ?>)</label><input class="lmz-input lmz-money" type="text" name="opening_balance" inputmode="decimal" value="0"></div>
			<div class="lmz-field"><label>تاریخ مانده‌ی اول دوره</label><input class="lmz-input lmz-date" type="text" name="opening_date" autocomplete="off" readonly placeholder="اختیاری"></div>
			<div class="lmz-field"><label>وضعیت</label><label class="lmz-check"><input type="checkbox" name="is_active" value="1" checked> فعال</label></div>
			<div class="lmz-field lmz-field-wide"><label>توضیحات</label><textarea class="lmz-textarea" name="note" rows="2"></textarea></div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn">ذخیره</button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
		</form>
	</div>
</div>

<div class="lmz-popup" id="lmz-pop-move" hidden>
	<div class="lmz-popup-card has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-move-title"><?php echo Lemomiz_FD_UI::popup_art(
 	'users'
 ); ?>
		<div class="lmz-popup-head"><h3 id="lmz-pop-move-title">انتقال حساب <span class="lmz-form-mode"></span></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
		<form id="lmz-move-form" class="lmz-ajax-form lmz-form" data-route="fin_account_move">
			<input type="hidden" name="id" value="0">
			<div class="lmz-field lmz-field-wide lmz-move-head">
				<div class="lmz-move-path"><span class="lmz-move-from">-</span><span class="lmz-move-arrow" aria-hidden="true">←</span><b class="lmz-move-to">مقصد را انتخاب کنید</b></div>
				<div class="lmz-muted lmz-tiny">حساب «<b class="lmz-move-acc"></b>» · مانده‌ی فعلی <b class="lmz-move-bal" dir="ltr"></b> <?php echo esc_html(
    	$cur
    ); ?></div>
			</div>
			<div class="lmz-field lmz-field-wide"><label>انتقال به *</label><select name="to_space_id" required class="lmz-move-sel"><option value="">انتخاب مقصد</option>
				<?php foreach ($spaces as $sp): ?><option value="<?php echo esc_attr($sp['id']); ?>"><?php echo esc_html(
	(int) $sp['id'] === (int) $biz_id && false === mb_strpos((string) $sp['name'], 'کسب')
		? $sp['name'] . ' (کسب‌وکار)'
		: $sp['name']
); ?></option><?php endforeach; ?>
			</select></div>
			<div class="lmz-field lmz-field-wide">
				<div class="lmz-move-box">
					<p><b>همه‌ی این موارد همراه حساب منتقل می‌شود</b> و از این به بعد زیرمجموعه‌ی همین حساب در مقصد حساب می‌شود:</p>
					<ul class="lmz-move-list"></ul>
					<p class="lmz-muted lmz-tiny">مانده‌ی حساب تغییر نمی‌کند؛ فقط صاحب آن عوض می‌شود. طلب و بدهی اعضا با کسب‌وکار و تسویه‌ی خودکار حقوق دوباره بر همین اساس محاسبه می‌شود. اگر این حساب، حساب دریافت حقوقِ عضوی باشد، حساب دیگری از همان عضو جایگزینش می‌شود. هر وقت لازم شد می‌توانید حساب را دوباره برگردانید.</p>
				</div>
			</div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn" data-confirm="حساب با همه‌ی گردشش منتقل شود؟"><?php echo Lemomiz_FD_UI::icon(
   	'move',
   	15
   ); ?> انتقال حساب</button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
		</form>
	</div>
</div>

<?php
$gy = isset($_GET['sal_year']) ? (int) $_GET['sal_year'] : (int) $cy;
$min_y = (int) $cy;
foreach ($timelines as $tl0) {
	if (!empty($tl0['months'])) {
		$min_y = min($min_y, (int) $tl0['months'][0]['jy']);
	}
}
$min_y = max(1390, min($min_y, (int) $cy - 1));
$gy = $gy < $min_y || $gy > (int) $cy + 1 ? (int) $cy : $gy;
$active = array_values(
	array_filter($people, function ($pp) use ($gy) {
		for ($m = 1; $m <= 12; $m++) {
			if (Lemomiz_FD_Personnel::is_employed_in($pp, $gy, $m)) {
				return true;
			}
		}
		return false;
	})
);
?>
<div class="lmz-popup" id="lmz-pop-salgrid" hidden>
	<div class="lmz-popup-card lmz-popup-card-wide lmz-popup-card-xl" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-salgrid-title">
		<div class="lmz-popup-head">
			<h3 id="lmz-pop-salgrid-title">حقوق سالانه <?php echo Lemomiz_FD_UI::info(
   	'حقوق هر عضو را برای هر ماه این سال یک‌جا وارد کنید. سال‌ها از سال شروع همکاری قدیمی‌ترین عضو در دسترس‌اند و ماه‌های خارج از دوره‌ی همکاری هر عضو قفل‌اند. با خانه‌ی «همه‌ی ماه‌ها» یک عدد برای کل ردیف پر می‌شود. ماه‌های بعد، اگر چیزی برایشان ثبت نشود، حقوق آخرین ماه ثبت‌شده را ادامه می‌دهند.'
   ); ?></h3>
			<select class="lmz-select lmz-salgrid-year" aria-label="سال">
				<?php for ($y = (int) $cy + 1; $y >= $min_y; $y--): ?>
					<option value="<?php echo esc_url(
     	Lemomiz_FD_Admin_App::view_url('finspace', null, null, ['sal_year' => $y]) . '#salgrid'
     ); ?>" <?php selected($gy, $y); ?>><?php echo esc_html('سال ' . call_user_func($fa, $y)); ?></option>
				<?php endfor; ?>
			</select>
			<button type="button" class="lmz-popup-close" aria-label="بستن">×</button>
		</div>
		<?php if (empty($active)): ?>
			<p class="lmz-muted">در این سال عضوی مشغول همکاری نبوده است. تاریخ شروع همکاری را در ویرایش عضو تنظیم کنید.</p>
		<?php else: ?>
		<form class="lmz-ajax-form" data-route="salary_grid_save">
			<input type="hidden" name="jy" value="<?php echo esc_attr($gy); ?>">
			<div class="lmz-table-scroll">
			<table class="lmz-table lmz-table-sm lmz-salgrid">
				<thead><tr><th>عضو</th><th>همه‌ی ماه‌ها</th><?php foreach (
    	Lemomiz_FD_Jalali::$months
    	as $mn => $ml
    ): ?><th><?php echo esc_html($ml); ?></th><?php endforeach; ?></tr></thead>
				<tbody>
				<?php foreach ($active as $p): ?>
					<tr>
						<th scope="row"><?php echo esc_html($p['full_name']); ?></th>
						<td><input class="lmz-input lmz-money lmz-salgrid-all" type="text" inputmode="decimal" aria-label="<?php echo esc_attr(
      	'همه‌ی ماه‌های ' . $p['full_name']
      ); ?>" placeholder="…"></td>
						<?php for ($m = 1; $m <= 12; $m++): ?>
							<?php if (Lemomiz_FD_Personnel::is_employed_in($p, $gy, $m)): ?>
								<td><input class="lmz-input lmz-money" type="text" inputmode="decimal" name="sal_<?php echo esc_attr(
        	(int) $p['id'] . '_' . $m
        ); ?>" value="<?php echo esc_attr(
	(float) Lemomiz_FD_Personnel::salary_for($p, $gy, $m)
); ?>" aria-label="<?php echo esc_attr($p['full_name'] . '، ' . Lemomiz_FD_Jalali::$months[$m]); ?>"></td>
							<?php else: ?>
								<td class="lmz-salgrid-off" title="خارج از دوره‌ی همکاری">-</td>
							<?php endif; ?>
						<?php endfor; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn"><?php echo $ic(
   	'check'
   ); ?> ذخیره‌ی حقوق سال <?php echo esc_html(
 	call_user_func($fa, $gy)
 ); ?></button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
		</form>
		<?php endif; ?>
	</div>
</div>
<?php foreach ($members as $p):

	$pid = (int) $p['id'];
	$tl = $timelines[$pid];
	if (empty($tl['months'])) {
		continue;
	}
	$tt = $tl['totals'];
	$labels = [];
	$d_dir = [];
	$d_auto = [];
	$d_due = [];
	$years = [];
	foreach ($tl['months'] as $tm) {
		$labels[] = Lemomiz_FD_Jalali::$months[$tm['jm']] . ' ' . substr((string) $tm['jy'], -2);
		$d_dir[] = round($tm['direct']);
		$d_auto[] = round($tm['auto']);
		$d_due[] = round($tm['due']);
		$years[$tm['jy']][] = $tm;
	}
	krsort($years);
	$f0 = $tl['months'][0];
	$hchart = [
		'type' => 'bar',
		'labels' => $labels,
		'stacked' => true,
		'currency' => $cur,
		'datasets' => [
			['label' => 'پرداخت حقوق', 'data' => $d_dir, 'color' => '#16a34a'],
			['label' => 'تسویه از واریزها', 'data' => $d_auto, 'color' => '#5eead4'],
			['label' => 'طلب', 'data' => $d_due, 'color' => '#dc2626']
		]
	];
	$pct = $tt['salary'] > 0 ? (int) round((100 * $tt['paid']) / $tt['salary']) : 100;
	?>
<div class="lmz-popup" id="lmz-pop-salhist-<?php echo esc_attr($pid); ?>" hidden>
	<div class="lmz-popup-card lmz-popup-card-wide lmz-popup-card-xl" role="dialog" aria-modal="true" aria-labelledby="lmz-salhist-t-<?php echo esc_attr(
 	$pid
 ); ?>">
		<div class="lmz-popup-head">
			<h3 id="lmz-salhist-t-<?php echo esc_attr($pid); ?>">سابقه‌ی حقوق <?php echo esc_html(
	$p['full_name']
); ?> <?php echo Lemomiz_FD_UI::info(
 	'هر ماه اول با «پرداخت حقوق» همان ماه تسویه می‌شود. پول‌های دیگری که کسب‌وکار به حساب‌های این عضو فرستاده (انتقال، تسویه‌ی درگاه، کارت به کارت و پرداخت اضافه) به‌ترتیب قدیمی‌ترین ماه‌های باقی‌مانده را صاف می‌کنند. این تسویه فقط نمایشی است و تراکنشی ساخته نمی‌شود؛ ثبت پرداخت برای یک ماه بعدی، ماه‌های قبل را تغییر نمی‌دهد.'
 ); ?></h3>
			<button type="button" class="lmz-popup-close" aria-label="بستن">×</button>
		</div>
		<p class="lmz-salhist-since">از <?php echo esc_html(
  	Lemomiz_FD_Jalali::$months[$f0['jm']] . ' ' . call_user_func($fa, $f0['jy'])
  ); ?> تا امروز (<?php echo esc_html(call_user_func($fa, count($tl['months']))); ?> ماه همکاری)</p>
		<div class="lmz-salhist-kpis">
			<div class="lmz-salhist-ring"><?php echo Lemomiz_FD_UI::ring(
   	$pct,
   	call_user_func($fa, $pct) . '٪',
   	'تسویه',
   	92
   ); ?></div>
			<div class="lmz-salhist-kpi"><span>کل حقوق تعلق‌گرفته</span><b><?php echo esc_html($money($tt['salary'])); ?></b></div>
			<div class="lmz-salhist-kpi is-good"><span>دریافت‌شده بابت حقوق</span><b><?php echo esc_html(
   	$money($tt['paid'])
   ); ?></b><small><?php echo esc_html(
	'پرداخت مستقیم ' .
		Lemomiz_FD_UI::millions_label($tt['direct']) .
		'، از واریزها ' .
		Lemomiz_FD_UI::millions_label($tt['auto'])
); ?></small></div>
			<div class="lmz-salhist-kpi <?php echo $tt['due'] > 0.5
   	? 'is-bad'
   	: 'is-good'; ?>"><span>طلب حقوق</span><b><?php echo $tt['due'] > 0.5
	? esc_html($money($tt['due']))
	: 'ندارد'; ?></b><?php if ($tt['unpaid_months']): ?><small><?php echo esc_html(
	call_user_func($fa, $tt['unpaid_months']) . ' ماه باز'
); ?></small><?php endif; ?></div>
			<?php if ($tt['surplus'] > 0.5): ?>
				<div class="lmz-salhist-kpi is-warn"><span>دریافتی بیش از حقوق</span><b><?php echo esc_html(
    	$money($tt['surplus'])
    ); ?></b><small>صرف بدهی‌ها یا برداشت شخصی</small></div>
			<?php endif; ?>
		</div>
		<div class="lmz-chart-box lmz-chart-box-sm"><canvas data-lmz-chart="<?php echo esc_attr(
  	wp_json_encode($hchart)
  ); ?>" role="img" aria-label="<?php echo esc_attr('نمودار ماهانه‌ی حقوق ' . $p['full_name']); ?>"></canvas></div>
		<div class="lmz-salhist-years">
		<?php
  $yi = 0;
  foreach ($years as $yy => $list):

  	$yd = 0.0;
  	foreach ($list as $tm) {
  		$yd += $tm['due'];
  	}
  	?>
			<details class="lmz-salhist-year" <?php echo 0 === $yi++ ? 'open' : ''; ?>>
				<summary><b><?php echo esc_html('سال ' . call_user_func($fa, $yy)); ?></b><span class="<?php echo $yd > 0.5
	? 'lmz-neg'
	: 'lmz-pos'; ?>"><?php echo $yd > 0.5
	? esc_html('طلب ' . Lemomiz_FD_UI::millions_label($yd))
	: 'تسویه'; ?></span></summary>
				<div class="lmz-table-scroll">
				<table class="lmz-table lmz-table-sm">
					<thead><tr><th>ماه</th><th>حقوق</th><th>پرداخت حقوق</th><th>تسویه از واریزها</th><th>مانده</th><th>وضعیت</th></tr></thead>
					<tbody>
					<?php foreach ($list as $tm):
     	if ($tm['salary'] <= 0) {
     		$stc = ['lmz-chip-muted', 'بدون حقوق'];
     	} elseif ($tm['due'] <= 0.5) {
     		$stc = $tm['auto'] > 0.5 ? ['lmz-chip-auto', 'تسویه از واریزها'] : ['lmz-chip-good', 'پرداخت شد'];
     	} elseif ($tm['direct'] + $tm['auto'] > 0.5) {
     		$stc = ['lmz-chip-warn', 'ناقص'];
     	} else {
     		$stc = ['lmz-chip-danger', 'پرداخت‌نشده'];
     	} ?>
						<tr>
							<td><?php echo esc_html(Lemomiz_FD_Jalali::$months[$tm['jm']]); ?></td>
							<td><?php echo esc_html(Lemomiz_FD_Jalali::money($tm['salary'])); ?></td>
							<td><?php echo $tm['direct'] > 0 ? esc_html(Lemomiz_FD_Jalali::money($tm['direct'])) : '-'; ?></td>
							<td><?php echo $tm['auto'] > 0 ? esc_html(Lemomiz_FD_Jalali::money($tm['auto'])) : '-'; ?></td>
							<td><?php echo $tm['due'] > 0.5
       	? '<b class="lmz-neg">' . esc_html(Lemomiz_FD_Jalali::money($tm['due'])) . '</b>'
       	: '-'; ?></td>
							<td><span class="lmz-chip <?php echo esc_attr($stc[0]); ?>"><?php echo esc_html($stc[1]); ?></span></td>
						</tr>
					<?php
     endforeach; ?>
					</tbody>
				</table>
				</div>
			</details>
		<?php
  endforeach;
  ?>
		</div>
	</div>
</div>
<?php
endforeach; ?>
<?php
include LEMOMIZ_FD_DIR . 'templates/partials/popup-ftx.php';
include LEMOMIZ_FD_DIR . 'templates/partials/popup-txn.php';

