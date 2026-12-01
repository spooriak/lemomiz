<?php
if (!defined('ABSPATH')) {
	exit();
}
$f = function ($key, $label, $wide = false, $attrs = '') {
	echo '<div class="lmz-field' .
		($wide ? ' lmz-field-wide' : '') .
		'"><label>' .
		esc_html($label) .
		'</label><input class="lmz-input" type="text" data-f="' .
		esc_attr($key) .
		'" ' .
		$attrs .
		'></div>';
};
?>
<div class="lmz-popup" id="lmz-pop-invoice" hidden>
	<div class="lmz-popup-card lmz-inv-card" role="dialog" aria-modal="true" aria-labelledby="lmz-inv-title">
		<div class="lmz-popup-head">
			<h3 id="lmz-inv-title">فاکتور سفارش <span class="lmz-inv-order"></span></h3>
			<button type="button" class="lmz-popup-close" aria-label="بستن">×</button>
		</div>
		<div class="lmz-inv-body">
			<form class="lmz-form lmz-inv-form" autocomplete="off">
				<div class="lmz-inv-kind lmz-seg-tabs" role="radiogroup" aria-label="نوع برگه">
					<label class="lmz-seg-tab"><input type="radio" name="inv_kind" value="invoice"> فاکتور فروش</label>
					<label class="lmz-seg-tab"><input type="radio" name="inv_kind" value="proforma"> پیش‌فاکتور</label>
				</div>
				<p class="lmz-inv-meta lmz-muted lmz-tiny"></p>
				<div class="lmz-field"><label>شماره‌ی برگه <?php echo Lemomiz_FD_UI::info(
    	'پیشوند (L فاکتور، Q پیش‌فاکتور)، سال، شماره‌ی سفارش و دو رقم آخر که خودتان تعیین می‌کنید؛ مثلاً L1405836501. اگر برای یک روز برگه‌ی دوم لازم شد، دو رقم آخر را ۰۲ بگذارید.'
    ); ?></label><div class="lmz-inv-num" dir="ltr"><span class="lmz-inv-base"></span><input class="lmz-input" data-f="suffix" inputmode="numeric" maxlength="2" aria-label="دو رقم آخر شماره"></div></div>
				<?php $f('title', 'عنوان برگه'); ?>
				<?php $f('date', 'تاریخ صدور', false, 'dir="ltr"'); ?>

				<h4 class="lmz-inv-h">فروشنده</h4>
				<?php
    $f('seller.name', 'نام فروشنده');
    $f('seller.phone', 'تلفن', false, 'dir="ltr"');
    $f('seller.nid', 'شناسه ملی / کد ملی', false, 'dir="ltr"');
    $f('seller.eco', 'شماره اقتصادی', false, 'dir="ltr"');
    $f('seller.reg', 'شماره ثبت', false, 'dir="ltr"');
    $f('seller.postcode', 'کد پستی', false, 'dir="ltr"');
    $f('seller.web', 'وب‌سایت', false, 'dir="ltr"');
    $f('seller.address', 'نشانی', true);
    ?>

				<h4 class="lmz-inv-h">خریدار</h4>
				<?php
    $f('buyer.name', 'نام شخص حقیقی / حقوقی');
    $f('buyer.phone', 'تلفن / نمابر', false, 'dir="ltr"');
    $f('buyer.nid', 'شناسه ملی / کد ملی', false, 'dir="ltr"');
    $f('buyer.eco', 'شماره اقتصادی', false, 'dir="ltr"');
    $f('buyer.reg', 'شماره ثبت', false, 'dir="ltr"');
    $f('buyer.postcode', 'کد پستی', false, 'dir="ltr"');
    $f('buyer.state', 'استان');
    $f('buyer.city', 'شهرستان');
    $f('buyer.address', 'نشانی', true);
    ?>

				<h4 class="lmz-inv-h">اقلام</h4>
				<div class="lmz-inv-items lmz-field-wide"></div>
				<button type="button" class="lmz-btn lmz-btn-light lmz-btn-sm lmz-inv-add lmz-field-wide"><?php echo Lemomiz_FD_UI::icon(
    	'plus',
    	14
    ); ?> افزودن ردیف</button>

				<h4 class="lmz-inv-h">جمع و پرداخت</h4>
				<?php
    $f('shipping', 'هزینه ارسال', false, 'inputmode="decimal"');
    $f('discount', 'تخفیف کلی', false, 'inputmode="decimal"');
    $f('tax', 'مالیات و عوارض ارزش افزوده', false, 'inputmode="decimal"');
    $f('payment', 'روش پرداخت');
    ?>
				<div class="lmz-field"><label>شرایط و نحوه فروش</label><select class="lmz-select" data-f="terms"><option value="cash">نقدی</option><option value="credit">غیر نقدی</option></select></div>
				<div class="lmz-field lmz-field-wide"><label>توضیحات</label><textarea class="lmz-textarea" data-f="note" rows="2"></textarea></div>
			</form>
			<div class="lmz-inv-preview-wrap" aria-label="پیش‌نمایش">
				<div class="lmz-inv-preview"></div>
			</div>
		</div>
		<div class="lmz-form-actions lmz-inv-actions">
			<button type="button" class="lmz-btn lmz-inv-pdf"><?php echo Lemomiz_FD_UI::icon('download', 15); ?> ذخیره PDF</button>
			<button type="button" class="lmz-btn lmz-btn-ghost lmz-inv-reset" title="همه‌چیز، از جمله تاریخ و شماره‌ی برگه، دوباره از سفارش ساخته می‌شود"><?php echo Lemomiz_FD_UI::icon(
   	'refresh',
   	15
   ); ?> بازنشانی از سفارش</button>
			<button type="button" class="lmz-btn lmz-btn-light lmz-inv-save"><?php echo Lemomiz_FD_UI::icon(
   	'check',
   	15
   ); ?> ذخیره</button>
			<button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">بستن</button>
		</div>
	</div>
</div>
