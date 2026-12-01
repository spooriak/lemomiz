<?php
if (!defined('ABSPATH')) {
	exit();
}
$cur = Lemomiz_FD_Settings::get('currency_label', 'تومان');
$fa = ['Lemomiz_FD_Jalali', 'to_persian_digits'];
$fa = function ($v) {
	return Lemomiz_FD_Jalali::to_persian_digits($v);
};
$models = Lemomiz_FD_Gateway::models();
$site_gws = Lemomiz_FD_Gateway::site_gateways();
$gw_accounts = Lemomiz_FD_Finspace::accounts_for_select(true);
$gw_acc_all = Lemomiz_FD_Finspace::accounts_for_select(false);
?>
<div class="lmz-panel">
	<div class="lmz-panel-head" style="display:flex;justify-content:space-between;align-items:center;">
		<h3>درگاه‌ها و شرایط تسویه</h3>
		<button type="button" class="lmz-btn" id="lmz-gw-add-model"><?php echo Lemomiz_FD_UI::icon(
  	'plus'
  ); ?> افزودن درگاه</button>
	</div>

	<div class="lmz-table-scroll">
	<table class="lmz-table">
		<thead><tr><th>نام درگاه</th><th>اقساط</th><th>حساب پیش‌فرض</th><th>عملیات</th></tr></thead>
		<tbody>
		<?php if (empty($models)): ?>
			<tr><td colspan="4" class="lmz-muted">هنوز درگاهی تعریف نشده است. با «افزودن درگاه» یکی از درگاه‌های سایت را انتخاب و شرایطش را وارد کنید.</td></tr>
		<?php else:foreach ($models as $mod):

  		$start_txt =
  			'same_month' === $mod['start_type']
  				? 'همان ماه'
  				: ('next_month' === $mod['start_type']
  					? 'ماه بعد'
  					: $fa($mod['start_after_days']) . ' روز بعد');
  		$ds_txt =
  			!empty($mod['date_start']) && '0000-00-00' !== $mod['date_start']
  				? Lemomiz_FD_Jalali::to_shamsi_string($mod['date_start'])
  				: '';
  		$de_txt =
  			!empty($mod['date_end']) && '0000-00-00' !== $mod['date_end']
  				? Lemomiz_FD_Jalali::to_shamsi_string($mod['date_end'])
  				: '';
  		if ('cash' === $mod['payment_type']) {
  			$start_txt = 'همان لحظه';
  		}
  		if ($ds_txt || $de_txt) {
  			$start_txt .=
  				'<br><small class="lmz-muted">بازه: ' .
  				($ds_txt ? $ds_txt : '…') .
  				' تا ' .
  				($de_txt ? $de_txt : 'بدون پایان (فعال)') .
  				'</small>';
  		}
  		$mj = wp_json_encode([
  			'id' => (int) $mod['id'],
  			'name' => $mod['name'],
  			'match_keywords' => $mod['match_keywords'],
  			'payment_type' => $mod['payment_type'],
  			'installment_count' => (int) $mod['installment_count'],
  			'fee_percent' => (float) $mod['fee_percent'],
  			'split_type' => $mod['split_type'],
  			'custom_splits_json' => $mod['custom_splits_json'],
  			'interval_type' => $mod['interval_type'],
  			'interval_days' => (int) $mod['interval_days'],
  			'settlement_day' => (int) $mod['settlement_day'],
  			'start_type' => $mod['start_type'],
  			'start_after_days' => (int) $mod['start_after_days'],
  			'date_start' =>
  				!empty($mod['date_start']) && '0000-00-00' !== $mod['date_start']
  					? Lemomiz_FD_Jalali::to_shamsi_string($mod['date_start'], false)
  					: '',
  			'date_end' =>
  				!empty($mod['date_end']) && '0000-00-00' !== $mod['date_end']
  					? Lemomiz_FD_Jalali::to_shamsi_string($mod['date_end'], false)
  					: '',
  			'is_active' => (int) $mod['is_active'],
  			'gateway_id' => (string) ($mod['gateway_id'] ?? ''),
  			'account_id' => !empty($mod['account_id']) ? (int) $mod['account_id'] : '',
  			'no_end' => empty($mod['date_end']) || '0000-00-00' === $mod['date_end'] ? 1 : 0
  		]);
  		?>
			<?php
   $gwid = (string) ($mod['gateway_id'] ?? '');
   $gwname = '' !== $gwid ? $site_gws[$gwid] ?? $mod['name'] : $mod['name'];
   $is_c = 'cash' === $mod['payment_type'];
   $fee = rtrim(rtrim(number_format((float) $mod['fee_percent'], 2), '0'), '.');
   ?>
			<tr class="<?php echo $mod['is_active'] ? '' : 'lmz-row-muted'; ?>">
				<td>
					<b><?php echo esc_html($gwname); ?></b>
					<span class="lmz-chip <?php echo $is_c ? 'lmz-chip-good' : 'lmz-chip-warn'; ?>"><?php echo esc_html(
	($is_c ? 'نقدی' : 'قسطی') . ' · ' . $fa($fee) . '٪'
); ?></span>
					<?php if (!$mod['is_active']): ?><span class="lmz-chip lmz-chip-muted">غیرفعال</span><?php endif; ?>
				</td>
				<td><?php echo $is_c ? 'یکجا' : esc_html($fa($mod['installment_count']) . ' قسط'); ?></td>
				<td><?php echo !empty($mod['account_id']) && isset($gw_acc_all[(int) $mod['account_id']])
    	? esc_html($gw_acc_all[(int) $mod['account_id']])
    	: '<span class="lmz-muted">-</span>'; ?></td>
				<td class="lmz-actions">
					<button type="button" class="lmz-btn lmz-btn-ghost lmz-gw-edit-model" data-json="<?php echo esc_attr(
     	$mj
     ); ?>">ویرایش</button>
					<?php if (!$is_c): ?><button type="button" class="lmz-btn lmz-btn-ghost lmz-gw-rebuild" data-id="<?php echo esc_attr(
	$mod['id']
); ?>" data-confirm="این کار اقساط آینده و دریافت‌نشده را بر اساس تنظیمات جدید بازسازی می‌کند. اقساط دریافت‌شده تغییر نمی‌کنند. ادامه می‌دهید؟">بروزرسانی اقساط آینده</button><?php endif; ?>
					<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="gw_model_delete" data-id="<?php echo esc_attr(
     	$mod['id']
     ); ?>" data-confirm="این مدل و اقساط دریافت‌نشده‌ی مرتبط حذف شوند؟" title="حذف"><?php echo Lemomiz_FD_UI::icon(
	'trash',
	15
); ?></button>
				</td>
			</tr>
		<?php
  	endforeach;endif; ?>
		</tbody>
	</table>
	</div>

</div>

<div class="lmz-popup" id="lmz-pop-model" hidden>
<div class="lmz-popup-card lmz-popup-card-wide has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-model-title"><?php echo Lemomiz_FD_UI::popup_art(
	'settings'
); ?>
	<div class="lmz-popup-head"><h3 id="lmz-pop-model-title">درگاه و شرایط تسویه</h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
	<form id="lmz-gw-model-form" class="lmz-ajax-form lmz-form" data-route="gw_model_save">
		<input type="hidden" name="id" value="0">
		<div class="lmz-field"><label>درگاه پرداخت سایت *</label>
			<select name="gateway_id" id="lmz-gw-gateway">
				<option value="">انتخاب درگاه</option>
				<?php foreach ($site_gws as $gk => $gl): ?><option value="<?php echo esc_attr($gk); ?>"><?php echo esc_html(
	$gl
); ?></option><?php endforeach; ?>
			</select>
		</div>
		<div class="lmz-field"><label>نام نمایشی</label><input class="lmz-input" type="text" name="name" placeholder="خالی = نام درگاه (مثلاً اسنپ‌پی ۲ ماهه)"></div>
		<div class="lmz-field"><label>حساب پیش‌فرض واریز <?php echo Lemomiz_FD_UI::info(
  	'واریزهای این درگاه از این به بعد به این حساب می‌رود. با عوض‌کردن آن، واریزهای قبلی روی حساب قبلی می‌مانند. اگر یک تسویه یا یک تراکنش به حساب دیگری واریز شده، همان‌جا در «تسویه درگاه‌ها» حسابش را عوض کنید.'
  ); ?></label>
			<select name="account_id"><option value="">بدون حساب</option><?php foreach (
   	$gw_accounts
   	as $aid => $al
   ): ?><option value="<?php echo esc_attr($aid); ?>"><?php echo esc_html($al); ?></option><?php endforeach; ?></select>
		</div>
		<div class="lmz-field"><label>تاریخ شروع (شمسی)</label><input class="lmz-input lmz-date" type="text" name="date_start" autocomplete="off" placeholder="خالی = از ابتدا" readonly></div>
		<div class="lmz-field lmz-gw-end-wrap"><label>تاریخ پایان (شمسی)</label><input class="lmz-input lmz-date" type="text" name="date_end" autocomplete="off" placeholder="انتخاب تاریخ پایان" readonly></div>
		<div class="lmz-field"><label>پایان</label><label class="lmz-check"><input type="checkbox" name="no_end" id="lmz-gw-noend" value="1" checked> بدون تاریخ پایان (فعال)</label></div>
		<div class="lmz-field"><label>نوع تسویه</label>
			<select name="payment_type" id="lmz-gw-ptype"><option value="cash">نقدی (تسویه‌ی یکجا)</option><option value="installment">قسطی / اعتباری</option></select>
		</div>
		<div class="lmz-field"><label>کارمزد درگاه (٪)</label><input class="lmz-input" type="text" name="fee_percent" inputmode="decimal" value="0" placeholder="مثلاً ۰٫۱ یا ۱۲"></div>
		<div class="lmz-field lmz-gw-inst-only"><label>تعداد اقساط / ماه‌های تسویه</label><input class="lmz-input" type="number" name="installment_count" min="1" value="1"></div>
		<div class="lmz-field lmz-gw-inst-only"><label>شروع واریز</label>
			<select name="start_type" id="lmz-gw-start"><option value="next_month">ماه بعد از سفارش</option><option value="same_month">همان ماه سفارش</option><option value="after_days">X روز بعد از سفارش</option></select>
		</div>
		<div class="lmz-field" id="lmz-gw-safter-wrap" style="display:none;"><label>شروع بعد از (روز)</label><input class="lmz-input" type="number" name="start_after_days" min="0" value="0"></div>
		<div class="lmz-field"><label>وضعیت</label><label class="lmz-check"><input type="checkbox" name="is_active" value="1" checked> فعال</label></div>
		<p class="lmz-note lmz-field-wide lmz-gw-cash-only">درگاه نقدی: مبلغ هر سفارش (منهای کارمزد) همان لحظه به «حساب واریز» در فضای مالی اضافه می‌شود؛ قسط و برنامه‌ی واریز ندارد. اگر آخر ماه مبلغ واقعی تسویه را ثبت کنید، همان مبنا قرار می‌گیرد.</p>
		<p class="lmz-note lmz-field-wide">پس از ذخیره، همه‌ی سفارش‌های این درگاه در بازه‌ی تعیین‌شده خودکار خوانده می‌شوند و سفارش‌های جدید هم هنگام ثبت/تغییر وضعیت اضافه می‌شوند. با ثبت «مبلغ واقعی واریز» در تسویه‌ی ماهانه، همه‌ی تراکنش‌های آن ماه تسویه‌شده علامت می‌خورند و کارمزد اضافه‌ی بانک خودکار به‌صورت هزینه‌ی «کارمزد تراکنش» ثبت می‌شود.</p>
		<details class="lmz-adv lmz-field-wide">
			<summary>تنظیمات پیشرفته (تقسیم اقساط، فاصله، کلیدواژه‌ها)</summary>
			<div class="lmz-adv-grid">
				<div class="lmz-field lmz-gw-inst-only"><label>نحوه تقسیم اقساط</label>
					<select name="split_type" id="lmz-gw-split"><option value="equal">مساوی</option><option value="custom">درصدی / سفارشی</option></select>
				</div>
				<div class="lmz-field" id="lmz-gw-custom-wrap" style="display:none;">
					<label>درصد هر قسط (با کاما، جمع = ۱۰۰)</label>
					<input class="lmz-input" type="text" name="custom_splits_csv" id="lmz-gw-custom-csv" placeholder="30,30,20,20">
				</div>
				<div class="lmz-field lmz-gw-inst-only"><label>فاصله‌ی زمانی اقساط</label>
					<select name="interval_type" id="lmz-gw-interval"><option value="monthly">ماهانه</option><option value="days">تعداد روز</option></select>
				</div>
				<div class="lmz-field" id="lmz-gw-idays-wrap" style="display:none;"><label>فاصله (روز)</label><input class="lmz-input" type="number" name="interval_days" min="1" value="30"></div>
				<div class="lmz-field" id="lmz-gw-sday-wrap"><label>روز واریز در ماه</label><input class="lmz-input" type="number" name="settlement_day" min="1" max="31" value="1"></div>
				<div class="lmz-field lmz-field-wide"><label>کلیدواژه‌های تشخیص (اختیاری؛ برای سفارش‌هایی که شناسه‌ی درگاه ندارند)</label><textarea class="lmz-textarea" name="match_keywords" rows="2" placeholder="snappay&#10;اسنپ پی"></textarea></div>
			</div>
		</details>
		<div class="lmz-form-actions lmz-field-wide">
			<button type="submit" class="lmz-btn">ذخیره</button>
			<button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close" id="lmz-gw-cancel-model">انصراف</button>
		</div>
	</form>
</div>
</div>


<?php if (!empty($lmz_in_settings)): ?>
<p class="lmz-note">سفارش‌های <b>کارت به کارت</b> (و واریز بانکی) مدل ندارند؛ در «تسویه و دریافت‌ها» برای هر سفارش فقط حساب واریز را انتخاب کنید. هر درگاه سایت فقط یک بار این‌جا تعریف می‌شود. درگاه <b>نقدی</b> (مثل بانک ملی) مبلغ هر سفارش را منهای کارمزد همان روز به «حساب تسویه» می‌ریزد؛ درگاه <b>قسطی</b> (مثل اسنپ‌پی) طبق تعداد قسط و زمان شروع، برنامه‌ی واریز می‌سازد. «بروزرسانی اقساط آینده» اقساطِ دریافت‌نشده را با شرایط جدید دوباره می‌سازد.</p>
<?php else: ?>
<!--lmz-shared:foot-->
<p class="lmz-note">سفارش‌های <b>کارت به کارت</b> (و واریز بانکی) مدل ندارند؛ در «تسویه و دریافت‌ها» برای هر سفارش فقط حساب واریز را انتخاب کنید. هر درگاه سایت فقط یک بار این‌جا تعریف می‌شود. درگاه <b>نقدی</b> (مثل بانک ملی) مبلغ هر سفارش را منهای کارمزد همان روز به «حساب تسویه» می‌ریزد؛ درگاه <b>قسطی</b> (مثل اسنپ‌پی) طبق تعداد قسط و زمان شروع، برنامه‌ی واریز می‌سازد. «بروزرسانی اقساط آینده» اقساطِ دریافت‌نشده را با شرایط جدید دوباره می‌سازد.</p>
<!--/lmz-shared-->
<?php endif; ?>
