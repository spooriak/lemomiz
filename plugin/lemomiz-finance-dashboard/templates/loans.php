<?php
if (!defined('ABSPATH')) {
	exit();
}
global $wpdb;
$cur = Lemomiz_FD_Settings::get('currency_label', 'تومان');
$table = Lemomiz_FD_Database::table('loans');
$inst = Lemomiz_FD_Database::table('loan_installments');
$rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY loan_date DESC, id DESC LIMIT 100", ARRAY_A);
$count_rows = $wpdb->get_results(
	"SELECT loan_id, COUNT(*) AS total_c, SUM( CASE WHEN status = 'paid' THEN 1 ELSE 0 END ) AS paid_c FROM {$inst} GROUP BY loan_id",
	ARRAY_A
);
$inst_counts = [];
foreach ((array) $count_rows as $cr) {
	$inst_counts[(int) $cr['loan_id']] = ['total' => (int) $cr['total_c'], 'paid' => (int) $cr['paid_c']];
}
$today_sh = Lemomiz_FD_Jalali::to_shamsi_string(current_time('Y-m-d'), false);
$acc_list = Lemomiz_FD_Finspace::accounts_for_select(true);
$acc_all = Lemomiz_FD_Finspace::accounts_for_select(false);
$def_acc = (int) Lemomiz_FD_Finspace::default_account_id();
$acc_sel = function ($name, $id, $empty = 'بدون حساب') use ($acc_list, $def_acc) {
	$h =
		'<select name="' .
		esc_attr($name) .
		'" id="' .
		esc_attr($id) .
		'" data-default="' .
		esc_attr($def_acc ? $def_acc : '') .
		'"><option value="">' .
		esc_html($empty) .
		'</option>';
	foreach ($acc_list as $aid => $al) {
		$h .=
			'<option value="' .
			esc_attr($aid) .
			'"' .
			selected($def_acc, $aid, false) .
			'>' .
			esc_html($al) .
			'</option>';
	}
	return $h . '</select>';
};
$today_g = current_time('Y-m-d');
$total_balance = Lemomiz_FD_Calculator::total_loan_balance();
$partner_labels = ['pouria' => 'پوریا', 'pedram' => 'پدرام'];
$status_labels = ['active' => 'در حال بازپرداخت', 'completed' => 'تسویه‌شده', 'paused' => 'متوقف'];
$status_chip = ['active' => 'lmz-chip', 'completed' => 'lmz-chip lmz-chip-good', 'paused' => 'lmz-chip lmz-chip-muted'];
$inst_status = ['unpaid' => 'پرداخت نشده', 'paid' => 'پرداخت شد', 'late' => 'دیرکرد', 'partial' => 'پرداخت ناقص'];
[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
$mrange = Lemomiz_FD_Jalali::shamsi_month_range($cy, $cm);
$m_start = substr($mrange['start'], 0, 10);
$m_end = substr($mrange['end'], 0, 10);
$msum = Lemomiz_FD_Calculator::loan_month_summary($cy, $cm);
$by_loan = [];
$ids = array_map('intval', wp_list_pluck((array) $rows, 'id'));
if ($ids) {
	$all_inst = (array) $wpdb->get_results(
		"SELECT * FROM {$inst} WHERE loan_id IN (" . implode(',', $ids) . ') ORDER BY loan_id ASC, installment_no ASC',
		ARRAY_A
	);
	foreach ($all_inst as $ai) {
		$by_loan[(int) $ai['loan_id']][] = $ai;
	}
}
$overdue_n = 0;
$overdue_sum = 0.0;
$total_paid = 0.0;
$active_n = 0;
$next_of = [];
foreach ((array) $rows as $lr) {
	$total_paid += (float) $lr['repaid_amount'];
	if ('completed' !== $lr['repayment_status']) {
		$active_n++;
	}
	foreach ($by_loan[(int) $lr['id']] ?? [] as $ai) {
		if ('paid' === $ai['status']) {
			continue;
		}
		if (!isset($next_of[(int) $lr['id']])) {
			$next_of[(int) $lr['id']] = $ai;
		}
		if ((string) $ai['due_date'] < $today_g) {
			$overdue_n++;
			$overdue_sum += (float) $ai['amount'];
		}
	}
}
$icon_of = function ($r) use (&$type_icon) {
	$ic = isset($r['icon']) ? (string) $r['icon'] : '';
	return '' !== $ic && isset(Lemomiz_FD_UI::commitment_icons()[$ic]) ? $ic : $type_icon($r['loan_type']);
};
$type_icon = function ($t) {
	$t = (string) $t;
	if (false !== strpos($t, 'اجاره')) {
		return 'home';
	}
	if (false !== strpos($t, 'خرید')) {
		return 'bag';
	}
	if (false !== strpos($t, 'اشتراک') || false !== strpos($t, 'سرویس')) {
		return 'repeat';
	}
	if (false !== strpos($t, 'وام') || false !== strpos($t, 'قرض')) {
		return 'bank';
	}
	return 'wallet';
};
$lender_of = function ($r) use ($partner_labels) {
	return 'partner' === $r['lender_type']
		? (isset($partner_labels[$r['lender_partner_key']])
			? $partner_labels[$r['lender_partner_key']]
			: 'شریک')
		: ($r['lender_name']
			? $r['lender_name']
			: 'منبع بیرونی');
};
$pct_of = function ($r) {
	$tot = (float) $r['total_repayment'];
	return $tot > 0 ? max(0, min(100, round(((float) $r['repaid_amount'] / $tot) * 100))) : 0;
};
$fa = ['Lemomiz_FD_Jalali', 'to_persian_digits'];
$ic = function ($n, $s = 16) {
	return Lemomiz_FD_UI::icon($n, $s);
};
?>

<div class="lmz-section-bar">
	<h3 class="lmz-section-title">تعهدات و پرداخت‌های دوره‌ای</h3>
	<div class="lmz-bar-actions"><button type="button" class="lmz-btn" data-lmz-open="#lmz-pop-loan"><?php echo $ic(
 	'plus'
 ); ?> ثبت تعهد</button></div>
</div>

<?php
$sum_total = 0.0;
foreach ((array) $rows as $lr) {
	$sum_total += (float) $lr['total_repayment'];
}
$all_pct = $sum_total > 0 ? max(0, min(100, round(($total_paid / $sum_total) * 100))) : 0;
?>
<?php if ($rows): ?>
<div class="lmz-panel lmz-loan-hero">
	<?php echo Lemomiz_FD_UI::ring($all_pct, call_user_func($fa, $all_pct) . '٪', 'پرداخت‌شده'); ?>
	<div class="lmz-hero-main">
		<span class="lmz-hero-label">مانده‌ی کل تعهدات</span>
		<b class="lmz-hero-value"><?php echo esc_html(Lemomiz_FD_Jalali::money($total_balance)); ?> <small><?php echo esc_html(
 	$cur
 ); ?></small></b>
		<span class="lmz-hero-sub">
			<span class="lmz-dot lmz-dot-good"></span>پرداخت‌شده <?php echo esc_html(Lemomiz_FD_UI::millions_label($total_paid)); ?>
			<span class="lmz-hero-sep">·</span>کل بازپرداخت <?php echo esc_html(Lemomiz_FD_UI::millions_label($sum_total)); ?>
		</span>
	</div>
	<div class="lmz-hero-side">
		<div class="lmz-hero-chip">
			<?php echo $ic('calendar', 15); ?>
			<span>اقساط <?php echo esc_html(Lemomiz_FD_Jalali::$months[(int) $cm]); ?></span>
			<b><?php echo esc_html(Lemomiz_FD_UI::millions_label($msum['due'])); ?></b>
			<?php echo Lemomiz_FD_UI::info(
   	'سررسید این ماه ' .
   		Lemomiz_FD_Jalali::money($msum['due']) .
   		' · پرداخت‌شده ' .
   		Lemomiz_FD_Jalali::money($msum['paid']) .
   		' · مانده ' .
   		Lemomiz_FD_Jalali::money($msum['unpaid']) .
   		' ' .
   		$cur
   ); ?>
		</div>
		<?php if ($overdue_n): ?>
			<div class="lmz-hero-chip is-bad"><?php echo $ic('alert', 15); ?><span><?php echo esc_html(
	call_user_func($fa, $overdue_n)
); ?> قسط سررسیدگذشته</span><b><?php echo esc_html(Lemomiz_FD_UI::millions_label($overdue_sum)); ?></b></div>
		<?php else: ?>
			<div class="lmz-hero-chip is-good"><?php echo $ic('check-circle', 15); ?><span>قسط عقب‌افتاده ندارید</span></div>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>

<div class="lmz-popup" id="lmz-pop-loan" hidden>
<div class="lmz-popup-card has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-loan-title"><?php echo Lemomiz_FD_UI::popup_art(
	'calendar'
); ?>
	<div class="lmz-popup-head"><h3 id="lmz-pop-loan-title">ثبت تعهد <span class="lmz-form-mode"></span></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
	<form id="lmz-loan-form" class="lmz-ajax-form lmz-form" data-route="loan_save">
		<input type="hidden" name="id" value="0">
		<div class="lmz-field">
			<label>تاریخ ثبت (شمسی) *</label>
			<input class="lmz-input lmz-date" type="text" name="date" autocomplete="off" placeholder="انتخاب تاریخ" value="<?php echo esc_attr(
   	$today_sh
   ); ?>" required readonly>
		</div>
		<input type="hidden" name="lender_type" value="external">
		<div class="lmz-field lmz-lender-name">
			<label>طرف حساب / عنوان * <small class="lmz-muted">(مثلاً بانک ملت، اجاره‌ی مغازه)</small></label>
			<input class="lmz-input" type="text" name="lender_name">
		</div>
		<div class="lmz-field">
			<label for="lmz-loan-acc">پرداخت اقساط از حساب <?php echo Lemomiz_FD_UI::info(
   	'هر قسط که «پرداخت شد» بخورد، به‌طور پیش‌فرض از این حساب کم می‌شود. اگر قسط را از حساب یکی از اعضا بدهید، طلب او از کسب‌وکار بالا می‌رود. هنگام پرداخت هر قسط هم می‌توانید حساب را عوض کنید.'
   ); ?></label>
			<?php echo $acc_sel('account_id', 'lmz-loan-acc'); ?>
		</div>
		<div class="lmz-field">
			<label>مبلغ اصل (<?php echo esc_html($cur); ?>) *</label>
			<input class="lmz-input lmz-money" type="text" name="amount" inputmode="decimal" value="0" required>
		</div>
		<div class="lmz-field">
			<label>نوع تعهد</label>
			<datalist id="lmz-loan-types"><option value="وام"><option value="اجاره"><option value="قسط خرید"><option value="اشتراک / سرویس"><option value="سایر"></datalist>
			<input class="lmz-input" type="text" name="loan_type" list="lmz-loan-types" placeholder="وام، اجاره، قسط خرید…">
		</div>
		<div class="lmz-field lmz-field-wide">
			<span class="lmz-field-label" id="lmz-loan-icon-l">آیکن تعهد</span>
			<div class="lmz-icon-picker" role="radiogroup" aria-labelledby="lmz-loan-icon-l">
				<?php foreach (Lemomiz_FD_UI::commitment_icons() as $ik => $il): ?>
					<label class="lmz-icon-opt" title="<?php echo esc_attr(
     	$il
     ); ?>"><input type="radio" name="icon" value="<?php echo esc_attr($ik); ?>" <?php checked(
	'bank',
	$ik
); ?> aria-label="<?php echo esc_attr($il); ?>"><span><?php echo $ic($ik, 20); ?><small><?php echo esc_html(
	$il
); ?></small></span></label>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="lmz-field">
			<label>نرخ سود/کارمزد (٪) <small class="lmz-muted">، اجاره: ۰</small></label>
			<input class="lmz-input" type="text" name="rate" inputmode="numeric" value="0">
		</div>
		<div class="lmz-field">
			<label>تعداد ماه پرداخت *</label>
			<input class="lmz-input" type="text" name="repayment_months" inputmode="numeric" value="0" required>
		</div>
		<div class="lmz-field">
			<label>تاریخ اولین پرداخت (شمسی) *</label>
			<input class="lmz-input lmz-date" type="text" name="repayment_start" autocomplete="off" placeholder="انتخاب تاریخ" value="<?php echo esc_attr(
   	$today_sh
   ); ?>" required readonly>
		</div>
		<div class="lmz-field">
			<label>وضعیت پرداخت</label>
			<select name="repayment_status">
				<option value="active">در حال بازپرداخت</option>
				<option value="completed">تسویه‌شده</option>
				<option value="paused">متوقف</option>
			</select>
		</div>
		<div class="lmz-field lmz-field-wide">
			<label>توضیحات</label>
			<textarea class="lmz-textarea" name="note"></textarea>
		</div>
		<div class="lmz-form-actions">
			<button type="submit" class="lmz-btn">ذخیره</button>
			<button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button>
		</div>
	</form>
</div>
</div>

<div class="lmz-popup" id="lmz-pop-inst" hidden>
<div class="lmz-popup-card has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-inst-title"><?php echo Lemomiz_FD_UI::popup_art(
	'receipt'
); ?>
	<div class="lmz-popup-head"><h3 id="lmz-pop-inst-title">ویرایش قسط <span class="lmz-form-mode"></span></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
	<form id="lmz-inst-form" class="lmz-ajax-form lmz-form" data-route="loan_installment_save">
		<input type="hidden" name="id" value="0">
		<div class="lmz-field">
			<label>تاریخ سررسید (شمسی)</label>
			<input class="lmz-input lmz-date" type="text" name="due_date" autocomplete="off" readonly>
		</div>
		<div class="lmz-field">
			<label>مبلغ قسط</label>
			<input class="lmz-input lmz-money" type="text" name="amount" inputmode="decimal" value="0">
		</div>
		<div class="lmz-field">
			<label>وضعیت</label>
			<select name="status">
				<?php foreach ($inst_status as $k => $label): ?>
					<option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="lmz-field">
			<label>تاریخ پرداخت واقعی (شمسی)</label>
			<input class="lmz-input lmz-date" type="text" name="paid_date" autocomplete="off" readonly>
		</div>
		<div class="lmz-field">
			<label>مبلغ پرداخت‌شده واقعی</label>
			<input class="lmz-input lmz-money" type="text" name="paid_amount" inputmode="decimal" value="0">
		</div>
		<div class="lmz-field">
			<label for="lmz-inst-acc">پرداخت از حساب</label>
			<?php echo $acc_sel('account_id', 'lmz-inst-acc'); ?>
		</div>
		<div class="lmz-field lmz-field-wide">
			<label>توضیحات</label>
			<input class="lmz-input" type="text" name="note">
		</div>
		<div class="lmz-form-actions">
			<button type="submit" class="lmz-btn">ذخیره قسط</button>
			<button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button>
		</div>
	</form>
</div>
</div>

<div class="lmz-popup" id="lmz-pop-instpay" hidden>
<div class="lmz-popup-card has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-instpay-title"><?php echo Lemomiz_FD_UI::popup_art(
	'wallet'
); ?>
	<div class="lmz-popup-head"><h3 id="lmz-pop-instpay-title">پرداخت قسط <span class="lmz-form-mode"></span></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
	<form id="lmz-instpay-form" class="lmz-ajax-form lmz-form" data-route="loan_installment_pay">
		<input type="hidden" name="id" value="0">
		<div class="lmz-field">
			<label for="lmz-ip-amt">مبلغ پرداختی (<?php echo esc_html($cur); ?>)</label>
			<input class="lmz-input lmz-money" id="lmz-ip-amt" type="text" name="paid_amount" inputmode="decimal">
		</div>
		<div class="lmz-field">
			<label for="lmz-ip-date">تاریخ پرداخت (شمسی)</label>
			<input class="lmz-input lmz-date" id="lmz-ip-date" type="text" name="paid_date" autocomplete="off" readonly value="<?php echo esc_attr(
   	$today_sh
   ); ?>" data-default="<?php echo esc_attr($today_sh); ?>">
		</div>
		<div class="lmz-field lmz-field-wide">
			<label for="lmz-ip-acc">از حساب <?php echo Lemomiz_FD_UI::info(
   	'مبلغ قسط از مانده‌ی این حساب کم می‌شود. اگر حساب یکی از اعضا باشد، به طلب او از کسب‌وکار اضافه می‌شود.'
   ); ?></label>
			<?php echo $acc_sel('account_id', 'lmz-ip-acc'); ?>
		</div>
		<div class="lmz-form-actions">
			<button type="submit" class="lmz-btn"><?php echo $ic('check'); ?> ثبت پرداخت</button>
			<button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button>
		</div>
	</form>
</div>
</div>

<?php if (empty($rows)): ?>
	<div class="lmz-panel"><div class="lmz-empty"><?php echo $ic(
 	'calendar',
 	30
 ); ?><p>تعهدی ثبت نشده است. وام، اجاره یا هر پرداخت ماهانه‌ی دیگری را ثبت کنید تا اقساطش خودکار ساخته شود.</p><button type="button" class="lmz-btn" data-lmz-open="#lmz-pop-loan"><?php echo $ic(
	'plus'
); ?> ثبت تعهد</button></div></div>
<?php else: ?>
<div class="lmz-loan-list">
	<?php foreach ($rows as $r): ?>
		<?php
  $lender = $lender_of($r);
  $json = wp_json_encode([
  	'id' => $r['id'],
  	'date' => Lemomiz_FD_Jalali::to_shamsi_string($r['loan_date'], false),
  	'lender_type' => 'external',
  	'lender_name' => $r['lender_name'] ? $r['lender_name'] : $lender,
  	'amount' => $r['amount'],
  	'loan_type' => $r['loan_type'],
  	'rate' => $r['rate'],
  	'repayment_months' => $r['repayment_months'],
  	'repayment_start' => $r['repayment_start']
  		? Lemomiz_FD_Jalali::to_shamsi_string($r['repayment_start'], false)
  		: '',
  	'repayment_status' => $r['repayment_status'],
  	'icon' => $icon_of($r),
  	'account_id' => !empty($r['account_id']) ? (int) $r['account_id'] : '',
  	'note' => $r['note']
  ]);
  $insts = $by_loan[(int) $r['id']] ?? [];
  $pct = $pct_of($r);
  $st = isset($status_labels[$r['repayment_status']]) ? $r['repayment_status'] : 'active';
  $nx = $next_of[(int) $r['id']] ?? null;
  $late = $nx && (string) $nx['due_date'] < $today_g;
  ?>
		<details class="lmz-loan <?php echo $late ? 'is-late' : ''; ?> <?php echo 'completed' === $st
 	? 'is-done'
 	: ''; ?>" id="lmz-loan-<?php echo esc_attr((int) $r['id']); ?>" <?php echo $late ? 'open' : ''; ?>>
			<summary class="lmz-loan-sum">
				<span class="lmz-loan-avatar"><?php echo $ic($icon_of($r), 18); ?></span>
				<span class="lmz-loan-name">
					<b><?php echo esc_html($lender); ?></b>
					<small><?php echo esc_html(
     	($r['loan_type'] ? $r['loan_type'] . ' · ' : '') .
     		'اصل ' .
     		Lemomiz_FD_UI::millions_label($r['amount']) .
     		' · نرخ ' .
     		call_user_func($fa, (float) $r['rate']) .
     		'٪' .
     		('active' !== $st ? ' · ' . $status_labels[$st] : '')
     ); ?></small>
				</span>
				<span class="lmz-loan-prog">
					<span class="lmz-progress"><span style="width:<?php echo esc_attr($pct); ?>%"></span></span>
					<small><?php echo esc_html(call_user_func($fa, $pct)); ?>٪ · <?php echo esc_html(
	call_user_func($fa, $inst_counts[$r['id']]['paid'] ?? 0) .
		' از ' .
		call_user_func($fa, $inst_counts[$r['id']]['total'] ?? 0)
); ?> قسط</small>
				</span>
				<span class="lmz-loan-rem"><small>مانده</small><b><?php echo esc_html(
    	Lemomiz_FD_Jalali::money($r['balance'])
    ); ?></b></span>
				<span class="lmz-loan-next <?php echo $late ? 'is-late' : ''; ?>">
					<?php if ($nx): ?>
						<small><?php echo $late ? 'عقب‌افتاده' : 'قسط بعدی'; ?></small><b><?php echo esc_html(
	Lemomiz_FD_Jalali::to_shamsi_string($nx['due_date'])
); ?></b>
					<?php else: ?>
						<small>اقساط</small><b>تمام شد</b>
					<?php endif; ?>
				</span>
				<span class="lmz-loan-chev" aria-hidden="true"><?php echo $ic('chevron', 18); ?></span>
			</summary>
			<div class="lmz-loan-detail">
				<div class="lmz-loan-bar">
					<span class="lmz-loan-facts-inline">
						کل بازپرداخت <b><?php echo esc_html(Lemomiz_FD_Jalali::money($r['total_repayment'])); ?></b>
						<span class="lmz-hero-sep">·</span> قسط ماهانه <b><?php echo esc_html(
      	Lemomiz_FD_Jalali::money($r['monthly_installment'])
      ); ?></b>
						<span class="lmz-hero-sep">·</span> پرداخت‌شده <b class="lmz-pos"><?php echo esc_html(
      	Lemomiz_FD_Jalali::money($r['repaid_amount'])
      ); ?></b>
					</span>
					<span class="lmz-actions">
						<form class="lmz-ajax-form lmz-inline-action" data-route="loan_installment_regenerate">
							<input type="hidden" name="loan_id" value="<?php echo esc_attr($r['id']); ?>">
							<button type="submit" class="lmz-icon-btn" data-confirm="اقساط پرداخت‌نشده بازسازی شوند؟" title="بازسازی اقساط" aria-label="بازسازی اقساط"><?php echo $ic(
       	'refresh',
       	15
       ); ?></button>
						</form>
						<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-loan-form" data-json="<?php echo esc_attr(
      	$json
      ); ?>" title="ویرایش تعهد" aria-label="ویرایش تعهد"><?php echo $ic('edit', 15); ?></button>
						<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="loan_delete" data-id="<?php echo esc_attr(
      	$r['id']
      ); ?>" data-confirm="این تعهد و همه‌ی اقساط و پرداخت‌هایش حذف شود؟" title="حذف تعهد" aria-label="حذف تعهد"><?php echo $ic(
	'trash',
	15
); ?></button>
					</span>
				</div>
				<?php if (empty($insts)): ?>
					<p class="lmz-muted lmz-tiny">قسطی ثبت نشده؛ «تعداد ماه» و «تاریخ اولین پرداخت» را در تعهد تنظیم کنید.</p>
				<?php else: ?>
					<div class="lmz-table-scroll">
					<table class="lmz-table lmz-table-sm lmz-inst-table">
						<thead><tr><th>#</th><th>سررسید</th><th>مبلغ</th><th>وضعیت</th><th>پرداخت</th><th></th></tr></thead>
						<tbody>
						<?php foreach ($insts as $it): ?>
							<?php
       $ijson = wp_json_encode([
       	'id' => $it['id'],
       	'due_date' => Lemomiz_FD_Jalali::to_shamsi_string($it['due_date'], false),
       	'amount' => $it['amount'],
       	'status' => $it['status'],
       	'paid_date' => $it['paid_date'] ? Lemomiz_FD_Jalali::to_shamsi_string($it['paid_date'], false) : '',
       	'paid_amount' => $it['paid_amount'],
       	'note' => $it['note'],
       	'account_id' => !empty($it['account_id'])
       		? (int) $it['account_id']
       		: (!empty($r['account_id'])
       			? (int) $r['account_id']
       			: '')
       ]);
       $pjson = wp_json_encode([
       	'id' => (int) $it['id'],
       	'paid_amount' => (float) $it['amount'],
       	'paid_date' => $today_sh,
       	'account_id' => !empty($r['account_id']) ? (int) $r['account_id'] : ($def_acc ? $def_acc : '')
       ]);
       $is_paid = 'paid' === $it['status'];
       $overdue = !$is_paid && !empty($it['due_date']) && (string) $it['due_date'] < $today_g;
       $this_m = !$is_paid && !$overdue && (string) $it['due_date'] >= $m_start && (string) $it['due_date'] <= $m_end;
       if ($is_paid) {
       	$chip = ['lmz-status is-done is-static', 'check', 'پرداخت شد'];
       } elseif ($overdue) {
       	$chip = ['lmz-status is-late is-static', 'alert', 'گذشته'];
       } elseif ($this_m) {
       	$chip = ['lmz-status is-wait is-static', 'clock', 'این ماه'];
       } else {
       	$chip = ['lmz-status is-idle is-static', 'calendar', 'آینده'];
       }
       $row_cls = $is_paid ? 'lmz-inst-paid' : ($overdue ? 'lmz-inst-overdue' : ($this_m ? 'lmz-inst-due' : ''));
       ?>
							<tr id="lmz-inst-<?php echo esc_attr((int) $it['id']); ?>" class="<?php echo esc_attr($row_cls); ?>">
								<td><span class="lmz-inst-no"><?php echo esc_html(call_user_func($fa, $it['installment_no'])); ?></span></td>
								<td><?php echo esc_html(Lemomiz_FD_Jalali::to_shamsi_string($it['due_date'])); ?></td>
								<td><b><?php echo esc_html(Lemomiz_FD_Jalali::money($it['amount'])); ?></b></td>
								<td><span class="<?php echo esc_attr($chip[0]); ?>"><?php echo $ic($chip[1], 13); ?><span><?php echo esc_html(
	$chip[2]
); ?></span></span><?php echo $it['note'] ? ' ' . Lemomiz_FD_UI::info($it['note']) : ''; ?></td>
								<td class="lmz-muted"><?php
        echo $it['paid_date']
        	? esc_html(
        		Lemomiz_FD_Jalali::to_shamsi_string($it['paid_date']) .
        			((float) $it['paid_amount'] > 0 && abs((float) $it['paid_amount'] - (float) $it['amount']) > 0.5
        				? '، ' . Lemomiz_FD_Jalali::money($it['paid_amount'])
        				: '')
        	)
        	: '-';
        echo $is_paid && !empty($it['account_id']) && isset($acc_all[(int) $it['account_id']])
        	? '<br><small>' . esc_html('از ' . $acc_all[(int) $it['account_id']]) . '</small>'
        	: '';
        ?></td>
								<td class="lmz-actions">
									<?php if (!$is_paid): ?>
										<button type="button" class="lmz-btn lmz-btn-good lmz-btn-sm lmz-edit" data-target="#lmz-instpay-form" data-json="<?php echo esc_attr(
          	$pjson
          ); ?>"><?php echo $ic('check', 14); ?> پرداخت</button>
									<?php else: ?>
										<button type="button" class="lmz-btn lmz-btn-ghost lmz-btn-sm lmz-action-btn" data-route="loan_installment_unpay" data-id="<?php echo esc_attr(
          	$it['id']
          ); ?>" data-confirm="این قسط به حالت پرداخت‌نشده برگردد؟">لغو</button>
									<?php endif; ?>
									<button type="button" class="lmz-icon-btn lmz-edit" data-target="#lmz-inst-form" data-json="<?php echo esc_attr(
         	$ijson
         ); ?>" aria-label="ویرایش قسط" title="ویرایش"><?php echo $ic('edit', 15); ?></button>
									<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="loan_installment_delete" data-id="<?php echo esc_attr(
         	$it['id']
         ); ?>" data-confirm="این قسط حذف شود؟" aria-label="حذف قسط" title="حذف"><?php echo $ic(
	'trash',
	15
); ?></button>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				<?php endif; ?>
			</div>
		</details>
	<?php endforeach; ?>
</div>
<?php endif; ?>
<!--lmz-shared:foot-->
<div class="lmz-note">
	هر پرداختی که در ماه‌های آینده باید انجام دهید (وام، اجاره‌ی مغازه، قسط خرید، اشتراک…) را این‌جا ثبت کنید. با «مبلغ اصل»، «نرخ (٪)» (برای اجاره صفر)، «تعداد ماه» و «تاریخ اولین پرداخت»، اقساط ماهانه خودکار ساخته می‌شوند. مثال اجاره: مبلغ اصل = اجاره‌ی ماهانه × تعداد ماه.
	برای هر قسط «پرداخت» را بزنید و حسابی را که از آن پرداخت شده انتخاب کنید تا مانده‌ی حساب‌ها و طلب اعضا درست بماند؛ ویرایش و حذف هم کنار هر قسط است. بازپرداخت ماه در داشبورد از سررسید همین اقساط خوانده می‌شود.
</div>
<!--/lmz-shared-->
