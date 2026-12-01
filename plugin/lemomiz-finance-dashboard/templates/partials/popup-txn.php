<?php
if (!defined('ABSPATH')) {
	exit();
}
$cur = isset($cur) ? $cur : Lemomiz_FD_Settings::get('currency_label', 'تومان');
$t_people = Lemomiz_FD_Personnel::all();
$t_cats = Lemomiz_FD_Calculator::expense_categories();
$t_def_acc = Lemomiz_FD_Finspace::default_account_id();
$t_biz = Lemomiz_FD_Finspace::business_space_id();
$t_today = Lemomiz_FD_Jalali::to_shamsi_string(current_time('Y-m-d'), false);
[$t_cy, $t_cm] = Lemomiz_FD_Jalali::current_shamsi();
$t_spaces = [];
foreach (Lemomiz_FD_Finspace::spaces() as $t_sp) {
	$t_spaces[(int) $t_sp['id']] = $t_sp['name'];
}
$t_accounts = [];
foreach (Lemomiz_FD_Finspace::accounts(true) as $t_a) {
	$t_accounts[] = [
		'id' => (int) $t_a['id'],
		'space' => (int) $t_a['space_id'],
		'label' =>
			(isset($t_spaces[(int) $t_a['space_id']]) ? $t_spaces[(int) $t_a['space_id']] . ' › ' : '') . $t_a['name']
	];
}
$t_pmap = [];
foreach ($t_people as $t_p) {
	$t_sal = [];
	for ($t_m = 1; $t_m <= 12; $t_m++) {
		$t_sal[$t_m] = (float) Lemomiz_FD_Personnel::salary_for($t_p, $t_cy, $t_m);
	}
	$t_pmap[(int) $t_p['id']] = [
		'space' => !empty($t_p['space_id']) ? (int) $t_p['space_id'] : 0,
		'acc' => !empty($t_p['account_id']) ? (int) $t_p['account_id'] : 0,
		'salary' => (float) $t_p['monthly_salary'],
		'year' => (int) $t_cy,
		'months' => $t_sal
	];
}
$acc_opts = function ($with_empty, $empty_label) use ($t_accounts) {
	$h = $with_empty ? '<option value="">' . esc_html($empty_label) . '</option>' : '';
	foreach ($t_accounts as $a) {
		$h .=
			'<option value="' .
			esc_attr($a['id']) .
			'" data-space="' .
			esc_attr($a['space']) .
			'">' .
			esc_html($a['label']) .
			'</option>';
	}
	return $h;
};
?>
<script type="application/json" id="lmz-txn-people"><?php echo wp_json_encode([
	'people' => $t_pmap,
	'biz' => $t_biz
]); ?></script>
<div class="lmz-popup" id="lmz-pop-txn" hidden>
	<div class="lmz-popup-card has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-txn-title"><?php echo Lemomiz_FD_UI::popup_art(
 	'wallet'
 ); ?>
		<div class="lmz-popup-head"><h3 id="lmz-pop-txn-title">ثبت تراکنش <span class="lmz-form-mode"></span></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
		<form id="lmz-txn-form" class="lmz-ajax-form lmz-form lmz-txn-form" data-route="txn_save">
			<input type="hidden" name="id" value="0">

			<input type="hidden" name="kind" value="expense" data-default="expense">
			<div class="lmz-field lmz-field-wide">
				<span class="lmz-field-label" id="lmz-txn-cat-l">دسته / موضوع</span>
				<div class="lmz-seg lmz-seg-3" role="radiogroup" aria-labelledby="lmz-txn-cat-l">
					<label class="lmz-seg-opt lmz-seg-expense"><input type="radio" name="category" value="general" data-kind="expense" checked><span><?php echo Lemomiz_FD_UI::icon(
     	'receipt',
     	18
     ); ?><b><?php echo esc_html(
	$t_cats['general'] ?? 'هزینه'
); ?></b><small>خرید، سرویس، کارمزد…</small></span></label>
					<label class="lmz-seg-opt lmz-seg-salary"><input type="radio" name="category" value="salary" data-kind="salary"><span><?php echo Lemomiz_FD_UI::icon(
     	'user',
     	18
     ); ?><b>حقوق و دستمزد</b><small>واریز به حساب فرد</small></span></label>
					<label class="lmz-seg-opt lmz-seg-transfer"><input type="radio" name="category" value="transfer" data-kind="transfer"><span><?php echo Lemomiz_FD_UI::icon(
     	'transfer',
     	18
     ); ?><b>انتقال پول</b><small>از یک حساب به حساب دیگر</small></span></label>
				</div>
				<div class="lmz-chip-picker" role="radiogroup" aria-label="دسته‌های دیگر هزینه">
					<span class="lmz-chip-picker-l">یا دسته‌ی دقیق‌تر:</span>
					<?php foreach ($t_cats as $k => $label):
     	if (in_array($k, ['general', 'salary'], true)) {
     		continue;
     	} ?>
						<label class="lmz-chip-opt"><input type="radio" name="category" value="<?php echo esc_attr(
      	$k
      ); ?>" data-kind="expense"><span><?php echo esc_html($label); ?></span></label>
					<?php
     endforeach; ?>
				</div>
			</div>

			<div class="lmz-field lmz-field-wide" data-kinds="expense transfer">
				<label for="lmz-txn-title"><span data-kinds="expense">عنوان هزینه *</span><span data-kinds="transfer">عنوان انتقال</span></label>
				<input class="lmz-input" id="lmz-txn-title" type="text" name="title" data-req-kinds="expense" placeholder="مثلاً خرید کارتن ارسال، اجاره‌ی سرور">
			</div>

			<div class="lmz-field" data-kinds="salary">
				<label for="lmz-txn-person">فرد *</label>
				<select name="personnel_id" id="lmz-txn-person" data-req-kinds="salary">
					<option value="">انتخاب فرد</option>
					<?php foreach ($t_people as $t_p): ?>
						<option value="<?php echo esc_attr($t_p['id']); ?>"><?php echo esc_html(
	$t_p['full_name'] . ($t_p['role'] ? '، ' . $t_p['role'] : '')
); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="lmz-field" data-kinds="salary">
				<label>حقوقِ ماه</label>
				<div class="lmz-inline-pair">
					<select name="sal_jm" aria-label="ماه حقوق" data-default="<?php echo esc_attr((int) $t_cm); ?>"><?php foreach (
	Lemomiz_FD_Jalali::$months
	as $mn => $ml
): ?><option value="<?php echo esc_attr($mn); ?>" <?php selected((int) $t_cm, $mn); ?>><?php echo esc_html(
	$ml
); ?></option><?php endforeach; ?></select>
					<input class="lmz-input" type="number" name="sal_jy" min="1390" max="1500" value="<?php echo esc_attr(
     	(int) $t_cy
     ); ?>" data-default="<?php echo esc_attr((int) $t_cy); ?>" aria-label="سال حقوق">
				</div>
			</div>

			<div class="lmz-field">
				<label for="lmz-txn-amount">مبلغ (<?php echo esc_html($cur); ?>) *</label>
				<input class="lmz-input lmz-money" id="lmz-txn-amount" type="text" name="amount" inputmode="decimal" required>
				<small class="lmz-help lmz-txn-sal-hint" data-kinds="salary" hidden></small>
			</div>
			<div class="lmz-field">
				<label for="lmz-txn-date">تاریخ (شمسی)</label>
				<input class="lmz-input lmz-date" id="lmz-txn-date" type="text" name="date" autocomplete="off" readonly value="<?php echo esc_attr(
    	$t_today
    ); ?>" data-default="<?php echo esc_attr($t_today); ?>">
			</div>


			<div class="lmz-field">
				<label for="lmz-txn-acc"><span data-kinds="expense salary">پرداخت از حساب</span><span data-kinds="transfer">از حساب *</span></label>
				<select name="account_id" id="lmz-txn-acc" data-default="<?php echo esc_attr(
    	$t_def_acc ? $t_def_acc : ''
    ); ?>" data-req-kinds="transfer">
					<?php echo $acc_opts(true, 'انتخاب حساب'); ?>
				</select>
			</div>
			<div class="lmz-field" data-kinds="salary transfer">
				<label for="lmz-txn-to"><span data-kinds="salary">واریز به حساب فرد</span><span data-kinds="transfer">به حساب *</span></label>
				<select name="to_account_id" id="lmz-txn-to" data-req-kinds="transfer">
					<?php echo $acc_opts(true, 'بدون حساب (خارج از سیستم)'); ?>
				</select>
				<small class="lmz-help lmz-txn-to-hint" data-kinds="salary" hidden></small>
			</div>

			<div class="lmz-field lmz-field-wide" data-kinds="expense">
				<span class="lmz-field-label" id="lmz-txn-real-l">وضعیت پرداخت</span>
				<div class="lmz-seg lmz-seg-real" role="radiogroup" aria-labelledby="lmz-txn-real-l">
					<label class="lmz-seg-opt lmz-seg-ok"><input type="radio" name="is_realized" value="1" checked><span><?php echo Lemomiz_FD_UI::icon(
     	'check-circle',
     	18
     ); ?><b>محقق شده</b><small>پرداخت قطعی؛ در حساب‌ها و سود و زیان می‌آید</small></span></label>
					<label class="lmz-seg-opt lmz-seg-wait"><input type="radio" name="is_realized" value="0"><span><?php echo Lemomiz_FD_UI::icon(
     	'clock',
     	18
     ); ?><b>در انتظار</b><small>هنوز پرداخت نشده؛ فعلاً حساب نمی‌شود</small></span></label>
				</div>
			</div>

			<div class="lmz-field lmz-field-wide"><label for="lmz-txn-note">توضیحات</label><textarea class="lmz-textarea" id="lmz-txn-note" name="note" rows="2"></textarea></div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn"><?php echo Lemomiz_FD_UI::icon(
   	'check'
   ); ?> ثبت تراکنش</button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
		</form>
	</div>
</div>
