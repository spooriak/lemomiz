<?php
if (!defined('ABSPATH')) {
	exit();
}
$cur = isset($cur) ? $cur : Lemomiz_FD_Settings::get('currency_label', 'تومان');
$tx_types = Lemomiz_FD_Finspace::tx_types();
$acc_sel = Lemomiz_FD_Finspace::accounts_for_select(true);
$today_sh = isset($today_sh) ? $today_sh : Lemomiz_FD_Jalali::to_shamsi_string(current_time('Y-m-d'), false);
$ftx_purp = Lemomiz_FD_Finspace::tx_purposes();
$ftx_ppl = class_exists('Lemomiz_FD_Personnel') ? Lemomiz_FD_Personnel::all() : [];
global $wpdb;
$ftx_loans = (array) $wpdb->get_results(
	'SELECT id, loan_date, lender_name, loan_type, amount FROM ' .
		Lemomiz_FD_Database::table('loans') .
		' ORDER BY loan_date DESC, id DESC LIMIT 300',
	ARRAY_A
);
?>
<div class="lmz-popup" id="lmz-pop-ftx" hidden>
	<div class="lmz-popup-card has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-ftx-title"><?php echo Lemomiz_FD_UI::popup_art(
 	'transfer'
 ); ?>
		<div class="lmz-popup-head"><h3 id="lmz-pop-ftx-title">تراکنش حساب <?php echo Lemomiz_FD_UI::info(
  	'هزینه‌ها و حقوق را از «ثبت تراکنش» در بخش پرداخت‌ها ثبت کنید تا در سود و زیان هم حساب شوند؛ این فرم برای واریز/برداشت/انتقالِ غیرهزینه‌ای است.'
  ); ?> <span class="lmz-form-mode"></span></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
		<form id="lmz-ftx-form" class="lmz-ajax-form lmz-form" data-route="fin_tx_save">
			<input type="hidden" name="id" value="0">
			<div class="lmz-field"><label>نوع تراکنش *</label><select name="tx_type" class="lmz-ftx-type"><?php foreach (
   	$tx_types
   	as $k => $l
   ): ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html(
	$l
); ?></option><?php endforeach; ?></select></div>
			<div class="lmz-field"><label>تاریخ (شمسی) *</label><input class="lmz-input lmz-date" type="text" name="tx_date" autocomplete="off" readonly required value="<?php echo esc_attr(
   	$today_sh
   ); ?>" data-default="<?php echo esc_attr($today_sh); ?>"></div>
			<div class="lmz-field"><label class="lmz-ftx-acc-label">حساب *</label><select name="account_id" required><option value="">انتخاب حساب</option><?php foreach (
   	$acc_sel
   	as $aid => $al
   ): ?><option value="<?php echo esc_attr($aid); ?>"><?php echo esc_html(
	$al
); ?></option><?php endforeach; ?></select></div>
			<div class="lmz-field lmz-ftx-to" hidden><label>به حساب *</label><select name="to_account_id"><option value="">حساب مقصد</option><?php foreach (
   	$acc_sel
   	as $aid => $al
   ): ?><option value="<?php echo esc_attr($aid); ?>"><?php echo esc_html(
	$al
); ?></option><?php endforeach; ?></select></div>
			<div class="lmz-field"><label>مبلغ (<?php echo esc_html(
   	$cur
   ); ?>) *</label><input class="lmz-input lmz-money" type="text" name="amount" inputmode="decimal" required></div>
			<div class="lmz-field lmz-ftx-purpose"><label>بابت <?php echo Lemomiz_FD_UI::info(
   	'اختیاری و فقط برای گزارش؛ روی هیچ محاسبه‌ای در لمومیز اثر ندارد.'
   ); ?></label><select name="purpose" class="lmz-ftx-purpose-sel"><option value="">بدون انتخاب</option><?php foreach (
	$ftx_purp
	as $pt => $plist
):
	foreach ($plist as $pk => $pl): ?><option value="<?php echo esc_attr($pk); ?>" data-for="<?php echo esc_attr(
	$pt
); ?>" data-link="<?php echo esc_attr(Lemomiz_FD_Finspace::tx_purpose_link($pk)); ?>"><?php echo esc_html(
	$pl
); ?></option><?php endforeach;
endforeach; ?></select></div>
			<div class="lmz-field lmz-ftx-person" hidden><label>شخص *</label><select name="person_id"><option value="">انتخاب شخص</option><?php foreach (
   	$ftx_ppl
   	as $pp
   ): ?><option value="<?php echo esc_attr($pp['id']); ?>"><?php echo esc_html(
	$pp['full_name']
); ?></option><?php endforeach; ?></select></div>
			<div class="lmz-field lmz-ftx-loan" hidden><label>وام *</label><select name="loan_id"><option value="">انتخاب وام</option><?php foreach (
   	$ftx_loans
   	as $ln
   ): ?><option value="<?php echo esc_attr($ln['id']); ?>"><?php echo esc_html(
	trim(
		($ln['lender_name'] ? $ln['lender_name'] : $ln['loan_type']) .
			'، ' .
			Lemomiz_FD_Jalali::money($ln['amount']) .
			($ln['loan_date'] ? '، ' . Lemomiz_FD_Jalali::to_shamsi_string($ln['loan_date'], false) : '')
	)
); ?></option><?php endforeach; ?></select></div>
			<div class="lmz-field"><label>عنوان</label><input class="lmz-input" type="text" name="title" placeholder="مثلاً آورده‌ی نقدی، برداشت شخصی"></div>
			<div class="lmz-field lmz-field-wide"><label>توضیحات</label><textarea class="lmz-textarea" name="note" rows="2"></textarea></div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn">ذخیره</button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
		</form>
	</div>
</div>
