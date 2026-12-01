<?php
if (!defined('ABSPATH')) {
	exit();
}
$s = Lemomiz_FD_Settings::all();
$tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'general';
$tabs = [
	'general' => ['عمومی', 'settings'],
	'categories' => ['دسته‌ها و نقش‌ها', 'list'],
	'reserves' => ['ذخایر ماهانه', 'calendar'],
	'label' => ['برچسب پستی', 'package'],
	'gateways' => ['درگاه‌ها و شرایط تسویه', 'wallet']
];
$api_admin = current_user_can('manage_options');
if ($api_admin) {
	$tabs['api'] = ['اتصال به افزونه سبد', 'link'];
}
if (!isset($tabs[$tab])) {
	$tab = 'general';
}
$ii = function ($t) {
	return Lemomiz_FD_UI::info($t);
};
$cur = $s['currency_label'];
$cap = get_option('lemomiz_fd_capability', 'manage_woocommerce');
$logo_id = (int) $s['logo_id'];
$logo_url = $logo_id ? wp_get_attachment_image_url($logo_id, 'medium') : '';
[$cur_jy, $cur_jm] = Lemomiz_FD_Jalali::current_shamsi();
$ms_jy = isset($_GET['ms_jy']) ? (int) $_GET['ms_jy'] : $cur_jy;
$ms_jm = isset($_GET['ms_jm']) ? (int) $_GET['ms_jm'] : $cur_jm;
if ($ms_jm < 1 || $ms_jm > 12) {
	$ms_jm = $cur_jm;
}
$eff = Lemomiz_FD_Monthly_Settings::get($ms_jy, $ms_jm);
$exact = Lemomiz_FD_Monthly_Settings::get_exact($ms_jy, $ms_jm);
$ms_rows = Lemomiz_FD_Monthly_Settings::all_rows();
$yr_list = Lemomiz_FD_Calculator::data_years();
$ms_people = [];
foreach (Lemomiz_FD_Personnel::all() as $pp) {
	if ((int) $pp['is_active']) {
		$ms_people[] = $pp;
	}
}
$ms_months = [];
for ($mi = 1; $mi <= 12; $mi++) {
	$me = Lemomiz_FD_Monthly_Settings::get($ms_jy, $mi);
	$mx = Lemomiz_FD_Monthly_Settings::get_exact($ms_jy, $mi);
	$sal = [];
	$tot = 0.0;
	foreach ($ms_people as $pp) {
		$pk = (string) (int) $pp['id'];
		$v = isset($me['salaries'][$pk]) ? (float) $me['salaries'][$pk] : (float) $pp['monthly_salary'];
		$sal[$pk] = $v;
		if (Lemomiz_FD_Personnel::is_employed_in($pp, $ms_jy, $mi)) {
			$tot += $v;
		}
	}
	$ms_months[$mi] = ['eff' => $me, 'exact' => !empty($mx), 'sal' => $sal, 'total' => $tot];
}
if (!in_array($ms_jy, $yr_list, true)) {
	array_unshift($yr_list, $ms_jy);
}
?>


<nav class="lmz-ftabs lmz-settings-ftabs" role="tablist" aria-label="بخش‌های تنظیمات">
	<?php foreach ($tabs as $tk => $tv): ?>
		<a role="tab" class="lmz-ftab <?php echo $tk === $tab ? 'is-active' : ''; ?>" data-stab="<?php echo esc_attr(
	$tk
); ?>" aria-selected="<?php echo $tk === $tab ? 'true' : 'false'; ?>" href="<?php echo esc_url(
	Lemomiz_FD_Admin_App::view_url('settings', null, null, ['tab' => $tk])
); ?>"><?php echo Lemomiz_FD_UI::icon($tv[1], 16); ?><span><?php echo esc_html($tv[0]); ?></span></a>
	<?php endforeach; ?>
</nav>

<form id="lmz-settings-form" class="lmz-ajax-form" data-route="settings_save">
	<div class="lmz-stab-pane" data-stab-pane="general" <?php echo 'general' === $tab ? '' : 'hidden'; ?>>
		<div class="lmz-panel">
			<h3>ووکامرس و دسترسی</h3>
			<div class="lmz-form">
				<div class="lmz-field lmz-field-wide">
					<label>وضعیت‌های معتبر سفارش <?php echo $ii(
     	'با کاما جدا کنید. فقط سفارش‌هایی که وضعیتشان در این فهرست باشد در درآمد و فروش حساب می‌شوند.'
     ); ?></label>
					<input class="lmz-input" type="text" name="valid_order_statuses" value="<?php echo esc_attr(
     	$s['valid_order_statuses']
     ); ?>">
				</div>
				<div class="lmz-field">
					<label>واحد پول</label>
					<input class="lmz-input" type="text" name="currency_label" value="<?php echo esc_attr($cur); ?>">
				</div>
				<?php if (current_user_can('manage_options')): ?>
					<div class="lmz-field">
						<label>سطح دسترسی موردنیاز (capability)</label>
						<input class="lmz-input" type="text" name="capability" value="<?php echo esc_attr($cap); ?>">
					</div>
				<?php endif; ?>
			</div>
		</div>
		<div class="lmz-panel">
			<h3>لوگوی داشبورد <?php echo $ii('لوگو در سایدبار کنار نام «مالی لمومیز» نمایش داده می‌شود.'); ?></h3>
			<div class="lmz-logo-row">
				<div class="lmz-logo-preview" id="lmz-logo-preview">
					<?php if ($logo_url): ?>
						<img src="<?php echo esc_url($logo_url); ?>" alt="لوگو">
					<?php else: ?>
						<span class="lmz-brand-mark">L</span>
					<?php endif; ?>
				</div>
				<input type="hidden" name="logo_id" id="lmz-logo-id" value="<?php echo esc_attr($logo_id); ?>">
				<button type="button" class="lmz-btn lmz-btn-light" id="lmz-logo-pick">انتخاب لوگو</button>
				<button type="button" class="lmz-btn lmz-btn-ghost" id="lmz-logo-clear">حذف لوگو</button>
			</div>
		</div>

		<div class="lmz-panel">
			<h3>مبنای محاسبه‌ی ذخایر و سود قابل تقسیم <?php echo $ii(
   	'در فروش قسطی همه‌ی پول ماه وارد حساب نمی‌شود؛ این گزینه تعیین می‌کند ذخایر و سود قابل تقسیم بر چه مبنایی حساب شوند.'
   ); ?></h3>
			<?php $cb = Lemomiz_FD_Settings::get('calc_basis', 'cash'); ?>
			<div class="lmz-radio-group">
				<label class="lmz-radio"><input type="radio" name="calc_basis" value="cash" <?php checked(
    	$cb,
    	'cash'
    ); ?>> <span><b>دریافت نقدی واقعی</b>، ذخایر و سود فقط از پولی که واقعاً همان ماه در دسترس است (توصیه‌شده)</span></label>
				<label class="lmz-radio"><input type="radio" name="calc_basis" value="registered" <?php checked(
    	$cb,
    	'registered'
    ); ?>> <span><b>فروش ثبت‌شده</b>، مثل حالت قبل، بر اساس کل فروش سفارش‌های ماه</span></label>
			</div>
		</div>

		<div class="lmz-settings-save"><button type="submit" class="lmz-btn"><?php echo Lemomiz_FD_UI::icon(
  	'check'
  ); ?> ذخیره تنظیمات</button></div>
	</div>
	<div class="lmz-stab-pane" data-stab-pane="categories" <?php echo 'categories' === $tab ? '' : 'hidden'; ?>>
		<div class="lmz-panel">
			<h3>دسته‌بندی هزینه‌ها <?php echo $ii(
   	'سه دسته‌ی «هزینه»، «حقوق و دستمزد کارکنان» و «انتقال پول» ثابت‌اند و فرم «ثبت تراکنش» با آن‌ها کار می‌کند. با حذف یک دسته، هزینه‌هایش به «سایر» منتقل می‌شوند. نوع «مستقیم» (تولید، بسته‌بندی، ارسال…) فقط برای سود ناخالص است.'
   ); ?></h3>
			<input type="hidden" name="cats_submitted" value="1">
			<div class="lmz-cat-rows" id="lmz-cat-rows">
				<?php foreach (Lemomiz_FD_Calculator::category_rows() as $cr):

    	$locked = in_array($cr['key'], Lemomiz_FD_Calculator::locked_categories(), true);
    	$fixed = in_array($cr['key'], Lemomiz_FD_Calculator::fixed_categories(), true);
    	?>
					<div class="lmz-cat-row">
						<input type="hidden" name="cat_key[]" value="<?php echo esc_attr($cr['key']); ?>">
						<input class="lmz-input" type="text" name="cat_label[]" value="<?php echo esc_attr(
      	$cr['label']
      ); ?>" aria-label="نام دسته" required <?php echo $fixed ? 'readonly title="نام این دسته ثابت است"' : ''; ?>>
						<select name="cat_type[]" class="lmz-select" aria-label="نوع دسته"><option value="operating" <?php selected(
      	$cr['type'],
      	'operating'
      ); ?>>عملیاتی</option><option value="direct" <?php selected($cr['type'], 'direct'); ?>>مستقیم</option></select>
						<?php if ($locked): ?>
							<span class="lmz-chip lmz-chip-muted" title="این دسته حذف‌شدنی نیست">ثابت</span>
						<?php else: ?>
							<button type="button" class="lmz-btn lmz-btn-danger lmz-cat-del lmz-minus-btn" aria-label="حذف دسته"><?php echo Lemomiz_FD_UI::icon(
       	'minus',
       	16
       ); ?></button>
						<?php endif; ?>
					</div>
				<?php
    endforeach; ?>
				<div class="lmz-cat-row lmz-cat-row-static">
					<input class="lmz-input" type="text" value="انتقال پول" readonly aria-label="نام دسته">
					<span class="lmz-chip lmz-chip-muted">بدون اثر در سود و زیان</span>
					<span class="lmz-chip lmz-chip-muted" title="این دسته حذف‌شدنی نیست">ثابت</span>
				</div>
			</div>
			<button type="button" class="lmz-btn lmz-btn-light lmz-cat-add"><?php echo Lemomiz_FD_UI::icon(
   	'plus'
   ); ?> افزودن دسته</button>
		</div>
		<div class="lmz-panel">
			<h3>نقش‌های اعضا <?php echo $ii(
   	'این فهرست در فرم «عضو» برای انتخاب نقش نمایش داده می‌شود. حذف یک نقش، نقشِ ثبت‌شده‌ی افراد فعلی را تغییر نمی‌دهد.'
   ); ?></h3>
			<input type="hidden" name="roles_submitted" value="1">
			<div class="lmz-role-rows" id="lmz-role-rows">
				<?php foreach (Lemomiz_FD_Personnel::roles() as $role_name): ?>
					<div class="lmz-cost-row lmz-role-row"><input class="lmz-input" type="text" name="roles[]" value="<?php echo esc_attr(
     	$role_name
     ); ?>" aria-label="نام نقش"><button type="button" class="lmz-btn lmz-btn-danger lmz-role-del lmz-minus-btn" aria-label="حذف نقش"><?php echo Lemomiz_FD_UI::icon(
	'minus',
	16
); ?></button></div>
				<?php endforeach; ?>
			</div>
			<button type="button" class="lmz-btn lmz-btn-light lmz-role-add"><?php echo Lemomiz_FD_UI::icon(
   	'plus'
   ); ?> افزودن نقش</button>
		</div>
		<div class="lmz-settings-save"><button type="submit" class="lmz-btn"><?php echo Lemomiz_FD_UI::icon(
  	'check'
  ); ?> ذخیره تنظیمات</button></div>
	</div>
	<div class="lmz-stab-pane" data-stab-pane="label" <?php echo 'label' === $tab ? '' : 'hidden'; ?>>
		<div class="lmz-panel">
			<h3>مشخصات فرستنده برای برچسب پستی <?php echo $ii(
   	'این اطلاعات در نیمه‌ی چپ همه‌ی برچسب‌های آدرس، روی نشان کم‌رنگ لمومیز، ثابت چاپ می‌شود. خانه‌ی خالی روی برچسب هم خالی می‌ماند.'
   ); ?></h3>
			<?php $sg = function ($k) {
   	return (string) Lemomiz_FD_Settings::get($k, '');
   }; ?>
			<div class="lmz-form">
				<div class="lmz-field"><label for="lmz-s-sname">فرستنده</label><input class="lmz-input" id="lmz-s-sname" type="text" name="sender_name" value="<?php echo esc_attr(
    	$sg('sender_name')
    ); ?>" placeholder="مثلاً استودیو لمومیز"></div>
				<div class="lmz-field"><label for="lmz-s-sphone">تلفن</label><input class="lmz-input" id="lmz-s-sphone" type="text" name="sender_phone" inputmode="tel" value="<?php echo esc_attr(
    	$sg('sender_phone')
    ); ?>"></div>
				<div class="lmz-field lmz-field-wide"><label for="lmz-s-saddr">آدرس کامل</label><textarea class="lmz-textarea" id="lmz-s-saddr" name="sender_address" rows="2" placeholder="استان، شهر، خیابان، پلاک، واحد"><?php echo esc_textarea(
    	$sg('sender_address')
    ); ?></textarea></div>
				<div class="lmz-field"><label for="lmz-s-ssp">صاپست</label><input class="lmz-input" id="lmz-s-ssp" type="text" name="sender_sapost" inputmode="numeric" value="<?php echo esc_attr(
    	$sg('sender_sapost')
    ); ?>"></div>
				<div class="lmz-field"><label for="lmz-s-snid">کدملی</label><input class="lmz-input" id="lmz-s-snid" type="text" name="sender_national_id" inputmode="numeric" value="<?php echo esc_attr(
    	$sg('sender_national_id')
    ); ?>"></div>
				<div class="lmz-field"><label for="lmz-s-smsg">تلگرام و بله</label><input class="lmz-input" id="lmz-s-smsg" type="text" name="sender_messenger" dir="ltr" value="<?php echo esc_attr(
    	$sg('sender_messenger')
    ); ?>" placeholder="@lemomizadmin"></div>
			</div>
		</div>
		<div class="lmz-panel">
			<h3>مشخصات فروشنده روی فاکتور <?php echo $ii(
   	'روی فاکتور و پیش‌فاکتور سفارش‌ها چاپ می‌شود. تلفن و نشانی همان مشخصات برچسب پستی است. اگر نام یا شناسه‌ی فروشنده خالی باشد، از فیلدهای برچسب پستی استفاده می‌شود.'
   ); ?></h3>
			<div class="lmz-form">
				<div class="lmz-field"><label for="lmz-s-iname">نام فروشنده</label><input class="lmz-input" id="lmz-s-iname" type="text" name="invoice_seller_name" value="<?php echo esc_attr(
    	$sg('invoice_seller_name')
    ); ?>" placeholder="<?php echo esc_attr($sg('sender_name')); ?>"></div>
				<div class="lmz-field"><label for="lmz-s-inid">شناسه ملی / کد ملی</label><input class="lmz-input" id="lmz-s-inid" type="text" name="invoice_seller_nid" inputmode="numeric" value="<?php echo esc_attr(
    	$sg('invoice_seller_nid')
    ); ?>"></div>
				<div class="lmz-field"><label for="lmz-s-ieco">کد اقتصادی</label><input class="lmz-input" id="lmz-s-ieco" type="text" name="invoice_seller_eco" inputmode="numeric" value="<?php echo esc_attr(
    	$sg('invoice_seller_eco')
    ); ?>"></div>
				<div class="lmz-field"><label for="lmz-s-ireg">شماره ثبت</label><input class="lmz-input" id="lmz-s-ireg" type="text" name="invoice_seller_reg" inputmode="numeric" value="<?php echo esc_attr(
    	$sg('invoice_seller_reg')
    ); ?>"></div>
				<div class="lmz-field"><label for="lmz-s-ipost">کد پستی</label><input class="lmz-input" id="lmz-s-ipost" type="text" name="invoice_seller_postcode" inputmode="numeric" value="<?php echo esc_attr(
    	$sg('invoice_seller_postcode')
    ); ?>"></div>
				<div class="lmz-field"><label for="lmz-s-ipre">پیشوند شماره فاکتور <?php echo $ii(
    	'حرف لاتین اول شماره‌ی فاکتور، مثل L برای لمومیز. شماره: پیشوند، سال، شماره‌ی سفارش و دو رقمی که در فاکتور انتخاب می‌کنید؛ مثلاً L1405836501. پیش‌فاکتور با Q (quotation) شروع می‌شود.'
    ); ?></label><input class="lmz-input lmz-ltr" id="lmz-s-ipre" type="text" name="invoice_prefix" dir="ltr" maxlength="4" value="<?php echo esc_attr(
	'' !== $sg('invoice_prefix') ? $sg('invoice_prefix') : 'L'
); ?>"></div>
				<div class="lmz-field lmz-field-wide"><label for="lmz-s-inote">توضیح پیش‌فرض پایین فاکتور</label><textarea class="lmz-textarea" id="lmz-s-inote" name="invoice_note" rows="2" placeholder="مثلاً: کالای فروخته‌شده تا ۷ روز قابل مرجوعی است."><?php echo esc_textarea(
    	$sg('invoice_note')
    ); ?></textarea></div>
			</div>
		</div>
		<div class="lmz-settings-save"><button type="submit" class="lmz-btn"><?php echo Lemomiz_FD_UI::icon(
  	'check'
  ); ?> ذخیره تنظیمات</button></div>
	</div>
</form>

<div class="lmz-stab-pane" data-stab-pane="reserves" <?php echo 'reserves' === $tab ? '' : 'hidden'; ?>>
<div class="lmz-panel">
	<div class="lmz-section-bar">
		<h3 class="lmz-section-title">درصد ذخایر هر ماه <?php echo $ii(
  	'درصد ذخایر برای هر ماه جداگانه تنظیم می‌شود؛ ماهی که تنظیم اختصاصی ندارد از نزدیک‌ترین ماهِ قبلی و در نهایت از پیش‌فرض استفاده می‌کند. حقوق اعضا از «اعضا و حساب‌ها › حقوق سالانه» تنظیم می‌شود.'
  ); ?></h3>
		<form method="get" class="lmz-period-form">
			<input type="hidden" name="page" value="<?php echo esc_attr(LEMOMIZ_FD_SLUG); ?>">
			<input type="hidden" name="view" value="settings">
			<input type="hidden" name="tab" value="reserves">
			<input type="hidden" name="ms_jm" value="<?php echo esc_attr($ms_jm); ?>">
			<select name="ms_jy" class="lmz-select" aria-label="سال">
				<?php foreach ($yr_list as $y): ?>
					<option value="<?php echo esc_attr($y); ?>" <?php selected($ms_jy, $y); ?>><?php echo esc_html(
	'سال ' . Lemomiz_FD_Jalali::to_persian_digits($y)
); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="lmz-btn lmz-btn-sm lmz-period-apply"><?php echo Lemomiz_FD_UI::icon(
   	'check',
   	14
   ); ?><span>نمایش</span></button>
		</form>
	</div>
	<div class="lmz-mtabs" role="tablist" aria-label="ماه‌های سال">
		<?php for ($mi = 1; $mi <= 12; $mi++): ?>
			<button type="button" role="tab" class="lmz-mtab <?php echo $mi === (int) $ms_jm
   	? 'is-active'
   	: ''; ?> <?php echo $ms_months[$mi]['exact'] ? '' : 'is-empty'; ?>" data-mtab="<?php echo esc_attr(
	$mi
); ?>" aria-selected="<?php echo $mi === (int) $ms_jm ? 'true' : 'false'; ?>">
				<span class="lmz-mtab-name"><?php echo esc_html(Lemomiz_FD_Jalali::$months[$mi]); ?></span>
				<span class="lmz-mtab-sum"><?php echo $ms_months[$mi]['exact'] ? 'اختصاصی' : 'پیش‌فرض'; ?></span>
			</button>
		<?php endfor; ?>
	</div>
	<?php for ($mi = 1; $mi <= 12; $mi++):

 	$mm = $ms_months[$mi];
 	$lbl = Lemomiz_FD_Jalali::$months[$mi] . ' ' . Lemomiz_FD_Jalali::to_persian_digits($ms_jy);
 	$mj = [
 		'ms_jy' => (int) $ms_jy,
 		'ms_jm' => $mi,
 		'ms_label' => $lbl,
 		'reserve_production_percent' => $mm['eff']['reserve_production_percent'],
 		'reserve_rnd_percent' => $mm['eff']['reserve_rnd_percent'],
 		'reserve_growth_percent' => $mm['eff']['reserve_growth_percent']
 	];
 	?>
		<div class="lmz-mtab-pane" data-mpane="<?php echo esc_attr($mi); ?>" role="tabpanel" <?php echo $mi === (int) $ms_jm
	? ''
	: 'hidden'; ?>>
			<div class="lmz-ms-summary">
				<span class="lmz-chip <?php echo $mm['exact'] ? 'lmz-chip-good' : 'lmz-chip-muted'; ?>"><?php echo $mm['exact']
	? 'تنظیم اختصاصی این ماه'
	: 'از تنظیم قبلی/پیش‌فرض'; ?></span>
				<span>ذخیره تولید: <b><?php echo esc_html(
    	Lemomiz_FD_Jalali::to_persian_digits($mm['eff']['reserve_production_percent'])
    ); ?>٪</b></span>
				<span>تحقیق و توسعه: <b><?php echo esc_html(
    	Lemomiz_FD_Jalali::to_persian_digits($mm['eff']['reserve_rnd_percent'])
    ); ?>٪</b></span>
				<span>رشد: <b><?php echo esc_html(
    	Lemomiz_FD_Jalali::to_persian_digits($mm['eff']['reserve_growth_percent'])
    ); ?>٪</b></span>
				<button type="button" class="lmz-btn lmz-edit" data-target="#lmz-msettings-form" data-json="<?php echo esc_attr(
    	wp_json_encode($mj)
    ); ?>"><?php echo Lemomiz_FD_UI::icon('edit', 15); ?> ویرایش تنظیمات <?php echo esc_html($lbl); ?></button>
			</div>
		</div>
	<?php
 endfor; ?>
</div>

<div class="lmz-popup" id="lmz-pop-msettings" hidden>
<div class="lmz-popup-card lmz-popup-card-wide has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-ms-title"><?php echo Lemomiz_FD_UI::popup_art(
	'settings'
); ?>
	<div class="lmz-popup-head"><h3 id="lmz-pop-ms-title">تنظیمات ماهانه</h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
	<form id="lmz-msettings-form" class="lmz-ajax-form lmz-form" data-route="monthly_settings_save">
		<input type="hidden" name="ms_jy" value="<?php echo esc_attr($ms_jy); ?>">
		<input type="hidden" name="ms_jm" value="<?php echo esc_attr($ms_jm); ?>">
		<div class="lmz-field lmz-field-wide"><label>ماه</label><input class="lmz-input" type="text" name="ms_label" readonly tabindex="-1"></div>
		<div class="lmz-field"><label>ذخیره تولید مجدد (٪)</label><input class="lmz-input" type="text" name="reserve_production_percent" inputmode="decimal"></div>
		<div class="lmz-field"><label>ذخیره تحقیق و توسعه (٪)</label><input class="lmz-input" type="text" name="reserve_rnd_percent" inputmode="decimal"></div>
		<div class="lmz-field"><label>ذخیره رشد کسب‌وکار (٪)</label><input class="lmz-input" type="text" name="reserve_growth_percent" inputmode="decimal"></div>
		<div class="lmz-form-actions"><button type="submit" class="lmz-btn">ذخیره تنظیمات این ماه</button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
	</form>
</div>
</div>

<?php if (!empty($ms_rows)): ?>
	<div class="lmz-panel">
		<h3>ماه‌های دارای تنظیم اختصاصی</h3>
		<div class="lmz-table-scroll">
		<table class="lmz-table lmz-table-sm">
			<thead><tr><th>ماه</th><th>جمع حقوق اعضا</th><th>تولید٪</th><th>R&D٪</th><th>رشد٪</th><th>حذف</th></tr></thead>
			<tbody>
			<?php foreach ($ms_rows as $row): ?>
				<tr>
					<td><?php echo esc_html(
     	Lemomiz_FD_Jalali::$months[(int) $row['jalali_month']] .
     		' ' .
     		Lemomiz_FD_Jalali::to_persian_digits($row['jalali_year'])
     ); ?></td>
					<td><?php
     $rs = json_decode((string) ($row['salaries_json'] ?? ''), true);
     echo esc_html(Lemomiz_FD_Jalali::money(is_array($rs) ? array_sum(array_map('floatval', $rs)) : 0));
     ?></td>
					<td><?php echo esc_html(Lemomiz_FD_Jalali::to_persian_digits($row['reserve_production_percent'])); ?></td>
					<td><?php echo esc_html(Lemomiz_FD_Jalali::to_persian_digits($row['reserve_rnd_percent'])); ?></td>
					<td><?php echo esc_html(Lemomiz_FD_Jalali::to_persian_digits($row['reserve_growth_percent'])); ?></td>
					<td class="lmz-actions">
						<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-del" data-route="monthly_settings_delete" data-id="<?php echo esc_attr(
      	$row['id']
      ); ?>" data-confirm="تنظیم اختصاصی این ماه حذف شود؟ محاسبات به تنظیم قبلی/پیش‌فرض برمی‌گردد." title="حذف"><?php echo Lemomiz_FD_UI::icon(
	'trash',
	15
); ?></button>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	</div>
<?php endif; ?>

<div class="lmz-panel">
	<h3>فرمول‌های محاسبه‌ی سود</h3>
	<table class="lmz-table">
		<tr><td>سود ناخالص</td><td>درآمد کل ماه − هزینه‌های مستقیم (تولید + بسته‌بندی + ارسال)</td></tr>
		<tr><td>سود عملیاتی</td><td>سود ناخالص − هزینه‌های عملیاتی − حقوق پرسنل</td></tr>
		<tr><td>سود بعد از تعهدات</td><td>سود عملیاتی − اقساط و تعهدات سررسید ماه</td></tr>
		<tr><td>مجموع ذخایر</td><td>(سود بعد از تعهدات، اگر مثبت) × مجموع درصد ذخایر</td></tr>
		<tr><td>سود واقعی قابل تقسیم</td><td>سود بعد از تعهدات − مجموع ذخایر</td></tr>
	</table>
</div>

<div class="lmz-panel">
	<h3>منطق جلوگیری از دوباره‌شماری</h3>
	<ul style="line-height:2.2;padding-right:18px;">
		<li><strong>بدهی‌ها و تعهدات</strong> فقط از بخش «تعهدات و اقساط» خوانده می‌شوند (مرجع یکتای بدهی).</li>
		<li><strong>هزینه‌ی مستقیم</strong> داشبورد از جدول «هزینه‌ها» می‌آید؛ <strong>هزینه‌ی واحد محصول</strong> فقط برای تحلیل سود تک‌محصول/سفارش است.</li>
		<li><strong>کارمزد اضافه‌ی بانک</strong> در تسویه‌ی درگاه، خودکار به‌صورت هزینه‌ی «کارمزد تراکنش بانکی» ثبت و در دریافتی نقدی برگشت داده می‌شود تا دو بار کسر نشود.</li>
		<li><strong>تراکنش‌های حساب شرکای نسخه‌ی قبل</strong> در دسته‌ی «منتقل‌شده از حساب شرکا» نگه داشته شده‌اند و در سود و زیان محاسبه نمی‌شوند.</li>
	</ul>
</div>
</div>

<div class="lmz-stab-pane is-standalone" data-stab-pane="gateways" <?php echo 'gateways' === $tab ? '' : 'hidden'; ?>>
	<?php
 $lmz_in_settings = true;
 include LEMOMIZ_FD_DIR . 'templates/gwmodels.php';
 ?>
</div>

<?php if ($api_admin):

	$api_on = Lemomiz_FD_Api::enabled();
	$api_key = Lemomiz_FD_Api::key_id();
	$api_hint = Lemomiz_FD_Api::secret_hint();
	$api_ips = implode("\n", Lemomiz_FD_Api::allowed_ips());
	$api_base = Lemomiz_FD_Api::base_url();
	$api_log = Lemomiz_FD_Api::log_rows();
	?>
<div class="lmz-stab-pane is-standalone" data-stab-pane="api" <?php echo 'api' === $tab ? '' : 'hidden'; ?>>
	<div class="lmz-panel lmz-api-panel">
		<div class="lmz-panel-head"><h3>اتصال به افزونه سبد <?php echo $ii(
  	'یک API فقط‌خواندنی که افزونه‌ی سبد با آن اطلاعات مالی را می‌خواند. این افزونه هیچ درخواستی بیرون نمی‌فرستد و هیچ داده‌ای از بیرون نمی‌پذیرد.'
  ); ?></h3>
			<span class="lmz-chip <?php echo $api_on ? 'lmz-chip-good' : 'lmz-chip-muted'; ?>"><?php echo $api_on
	? 'روشن'
	: 'خاموش'; ?></span></div>
		<form id="lmz-api-form" class="lmz-ajax-form lmz-form" data-route="api_settings_save">
			<div class="lmz-field lmz-field-wide"><label>وضعیت API</label><label class="lmz-check"><input type="checkbox" name="api_enabled" value="1" <?php checked(
   	$api_on
   ); ?>> دسترسی افزونه سبد روشن باشد</label></div>
			<div class="lmz-field lmz-field-wide"><label>IPهای مجاز <?php echo $ii(
   	'هر خط یک IP. اگر خالی باشد درخواست از هر IP پذیرفته می‌شود (امضا همچنان الزامی است). IP از REMOTE_ADDR خوانده می‌شود؛ اگر سایت پشت CDN یا پروکسی است، IP پروکسی را وارد کنید یا خالی بگذارید.'
   ); ?></label><textarea class="lmz-textarea lmz-ltr" name="api_allowed_ips" rows="3" dir="ltr" placeholder="203.0.113.10"><?php echo esc_textarea(
	$api_ips
); ?></textarea></div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn"><?php echo Lemomiz_FD_UI::icon(
   	'check'
   ); ?> ذخیره</button></div>
		</form>
	</div>

	<div class="lmz-panel lmz-api-panel">
		<div class="lmz-panel-head"><h3>کلید دسترسی</h3></div>
		<dl class="lmz-api-kv">
			<div><dt>آدرس پایه</dt><dd><code class="lmz-ltr" dir="ltr" id="lmz-api-base"><?php echo esc_html(
   	$api_base
   ); ?></code> <button type="button" class="lmz-icon-btn lmz-copy" data-copy="#lmz-api-base" aria-label="کپی آدرس پایه" title="کپی"><?php echo Lemomiz_FD_UI::icon(
	'copy',
	15
); ?></button></dd></div>
			<div><dt>Key ID</dt><dd><code class="lmz-ltr" dir="ltr" id="lmz-api-key"><?php echo esc_html(
   	'' !== $api_key ? $api_key : '-'
   ); ?></code><?php if (
	'' !== $api_key
): ?> <button type="button" class="lmz-icon-btn lmz-copy" data-copy="#lmz-api-key" aria-label="کپی Key ID" title="کپی"><?php echo Lemomiz_FD_UI::icon(
 	'copy',
 	15
 ); ?></button><?php endif; ?></dd></div>
			<div><dt>Secret</dt><dd><code class="lmz-ltr" dir="ltr" id="lmz-api-hint"><?php echo esc_html(
   	'' !== $api_hint ? '••••••••' . $api_hint : 'ساخته نشده'
   ); ?></code></dd></div>
		</dl>
		<div class="lmz-api-secret" id="lmz-api-secret" hidden>
			<p><strong>این Secret فقط همین یک بار نمایش داده می‌شود.</strong> آن را کپی کنید و در تنظیمات افزونه سبد وارد کنید.</p>
			<div class="lmz-api-secret-row"><code class="lmz-ltr" dir="ltr" id="lmz-api-secret-val"></code> <button type="button" class="lmz-btn lmz-btn-light lmz-btn-sm lmz-copy" data-copy="#lmz-api-secret-val"><?php echo Lemomiz_FD_UI::icon(
   	'copy',
   	15
   ); ?> کپی Secret</button></div>
		</div>
		<div class="lmz-form-actions"><button type="button" class="lmz-btn lmz-btn-ghost" id="lmz-api-rotate" data-confirm="<?php echo esc_attr(
  	'' !== $api_key
  		? 'کلید جدید ساخته شود؟ کلید فعلی فوراً باطل می‌شود و افزونه سبد تا وارد کردن کلید جدید قطع خواهد شد.'
  		: 'کلید دسترسی ساخته شود؟'
  ); ?>"><?php echo Lemomiz_FD_UI::icon('key', 15); ?> ساخت کلید جدید</button></div>
	</div>

	<div class="lmz-panel lmz-api-panel">
		<div class="lmz-panel-head"><h3>آخرین درخواست‌ها <small class="lmz-muted">۵۰ مورد آخر</small></h3></div>
		<?php if (empty($api_log)): ?>
			<p class="lmz-muted">هنوز درخواستی ثبت نشده است.</p>
		<?php else: ?>
			<div class="lmz-table-scroll">
			<table class="lmz-table lmz-table-sm">
				<thead><tr><th>زمان</th><th>مسیر</th><th>IP</th><th>وضعیت</th><th>کد خطا</th></tr></thead>
				<tbody>
				<?php foreach ($api_log as $li => $lg):

    	$lt = !empty($lg['time'])
    		? get_date_from_gmt(str_replace(['T', 'Z'], [' ', ''], (string) $lg['time']), 'Y-m-d H:i')
    		: '';
    	$st = (int) ($lg['status'] ?? 0);
    	?>
					<tr<?php echo $li >= 10 ? ' class="lmz-api-log-more" hidden' : ''; ?>>
						<td><?php echo esc_html(
      	$lt
      		? Lemomiz_FD_Jalali::to_shamsi_string(substr($lt, 0, 10)) .
      			' ' .
      			Lemomiz_FD_Jalali::to_persian_digits(substr($lt, 11, 5))
      		: '-'
      ); ?></td>
						<td><code class="lmz-ltr" dir="ltr"><?php echo esc_html((string) ($lg['route'] ?? '')); ?></code></td>
						<td><code class="lmz-ltr" dir="ltr"><?php echo esc_html((string) ($lg['ip'] ?? '')); ?></code></td>
						<td><span class="lmz-chip <?php echo $st >= 200 && $st < 300
      	? 'lmz-chip-good'
      	: 'lmz-chip-bad'; ?>"><?php echo esc_html((string) $st); ?></span></td>
						<td><code class="lmz-ltr" dir="ltr"><?php echo esc_html((string) ($lg['code'] ?? '')); ?></code></td>
					</tr>
				<?php
    endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php if (count($api_log) > 10): ?>
				<button type="button" class="lmz-btn lmz-btn-ghost lmz-btn-sm" id="lmz-api-log-toggle" onclick="document.querySelectorAll('.lmz-api-log-more').forEach(function(r){r.hidden=false;});this.remove();">نمایش همه (<?php echo esc_html(
    	Lemomiz_FD_Jalali::to_persian_digits(count($api_log))
    ); ?>)</button>
			<?php endif; ?>
		<?php endif; ?>
		<p class="lmz-muted lmz-tiny">مستندات کامل قرارداد و نمونه‌ی امضا در فایل API.md داخل پوشه‌ی افزونه است.</p>
	</div>
</div>
<?php
endif; ?>
