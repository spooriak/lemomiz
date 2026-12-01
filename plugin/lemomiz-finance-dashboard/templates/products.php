<?php
if (!defined('ABSPATH')) {
	exit();
}
global $wpdb;
$cur = Lemomiz_FD_Settings::get('currency_label', 'تومان');
if (!Lemomiz_FD_WooCommerce_Reader::is_active()) {
	echo '<div class="lmz-alert lmz-alert-warn">ووکامرس فعال نیست؛ محصولی برای نمایش وجود ندارد.</div>';
	return;
}
$search = isset($_GET['ps']) ? sanitize_text_field(wp_unslash($_GET['ps'])) : '';
$ppage = isset($_GET['ppage']) ? max(1, (int) $_GET['ppage']) : 1;
$per_page = isset($_GET['pp']) ? (int) $_GET['pp'] : 20;
if (!in_array($per_page, [20, 50, 100], true)) {
	$per_page = 20;
}
$data = Lemomiz_FD_WooCommerce_Reader::get_product_rows($ppage, $per_page, $search);
$pstats = Lemomiz_FD_Calculator::product_stats(!empty($ctx['refresh']));
$pc_table = Lemomiz_FD_Database::table('product_costs');
$pc_rows = $wpdb->get_results("SELECT * FROM {$pc_table}", ARRAY_A);
$costs = [];
foreach ((array) $pc_rows as $c) {
	$costs[(int) $c['woo_product_id']] = $c;
}
$unit_cost = function ($pid) use ($costs) {
	if (!isset($costs[$pid])) {
		return 0.0;
	}
	$c = $costs[$pid];
	return (float) $c['material_cost'] +
		(float) $c['production_cost'] +
		(float) $c['packaging_cost'] +
		(float) $c['shipping_cost'];
};
$cost_items = function ($pid) use ($costs) {
	if (!isset($costs[$pid])) {
		return [];
	}
	$c = $costs[$pid];
	$arr = !empty($c['cost_items_json']) ? json_decode($c['cost_items_json'], true) : null;
	if (is_array($arr) && !empty($arr)) {
		return $arr;
	}
	$out = [];
	foreach (
		[
			'material_cost' => 'مواد اولیه',
			'production_cost' => 'تولید',
			'packaging_cost' => 'بسته‌بندی',
			'shipping_cost' => 'جعبه ارسال'
		]
		as $col => $lbl
	) {
		if ((float) $c[$col] > 0) {
			$out[] = ['title' => $lbl, 'amount' => (float) $c[$col]];
		}
	}
	return $out;
};
$var_cost = function ($vid, $parent) use ($costs, $unit_cost) {
	return isset($costs[$vid]) ? $unit_cost($vid) : $unit_cost($parent);
};
$eye_json = function ($pid, $vid) use ($costs, $cost_items) {
	$key = $vid ? $vid : $pid;
	return wp_json_encode([
		'product_id' => (int) $pid,
		'variation_id' => (int) $vid,
		'items' => $cost_items($key),
		'note' => isset($costs[$key]) ? (string) $costs[$key]['internal_note'] : ''
	]);
};
$products_select = Lemomiz_FD_WooCommerce_Reader::get_products_for_select(300);
$pname_map = [];
foreach ($products_select as $ps) {
	$pname_map[(int) $ps['id']] = $ps['name'];
}
?>

<div class="lmz-cards lmz-cards-compact">
	<div class="lmz-card lmz-card-primary">
		<div class="lmz-card-label">همه محصولات</div>
		<div class="lmz-card-value"><?php echo esc_html(
  	Lemomiz_FD_Jalali::to_persian_digits($pstats['total_products'])
  ); ?></div>
	</div>
	<div class="lmz-card lmz-card-good">
		<div class="lmz-card-label">ارزش محصولات موجود</div>
		<div class="lmz-card-value"><?php echo esc_html(
  	Lemomiz_FD_Jalali::money($pstats['inventory_value'])
  ); ?> <small><?php echo esc_html($cur); ?></small></div>
	</div>
	<div class="lmz-card">
		<div class="lmz-card-label">هزینه تولید موجودی <?php echo Lemomiz_FD_UI::info(
  	'هزینه تولید واحد × موجودی هر محصول/تنوع'
  ); ?></div>
		<div class="lmz-card-value"><?php echo esc_html(
  	Lemomiz_FD_Jalali::money($pstats['production_value'])
  ); ?> <small><?php echo esc_html($cur); ?></small></div>
	</div>
</div>

<div class="lmz-panel lmz-pc-panel lmz-list">
	<div class="lmz-list-head">
		<h3>فهرست محصولات <small class="lmz-list-count"><?php echo esc_html(
  	Lemomiz_FD_Jalali::to_persian_digits((int) $data['total'])
  ); ?> محصول</small></h3>
		<div class="lmz-list-head-tools">
			<div class="lmz-seg-tabs lmz-view-toggle" role="group" aria-label="نمای محصولات">
				<button type="button" class="lmz-seg-tab is-active" data-setview="list" aria-pressed="true"><?php echo Lemomiz_FD_UI::icon(
    	'list',
    	15
    ); ?> فهرست</button>
				<button type="button" class="lmz-seg-tab" data-setview="cards" aria-pressed="false"><?php echo Lemomiz_FD_UI::icon(
    	'package',
    	15
    ); ?> کارت</button>
			</div>
			<select name="pp" form="lmz-prod-filter" class="lmz-select lmz-list-pp" aria-label="تعداد در هر صفحه" onchange="this.form.submit()">
				<?php foreach ([20, 50, 100] as $opt): ?>
					<option value="<?php echo esc_attr($opt); ?>" <?php selected($per_page, $opt); ?>><?php echo esc_html(
	Lemomiz_FD_Jalali::to_persian_digits($opt)
); ?> در هر صفحه</option>
				<?php endforeach; ?>
			</select>
			<button type="button" class="lmz-btn lmz-btn-light" data-lmz-open="#lmz-pop-wholesale"><?php echo Lemomiz_FD_UI::icon(
   	'receipt',
   	15
   ); ?> فروش عمده و کاتالوگ</button>
		</div>
	</div>
	<form method="get" class="lmz-list-tools" id="lmz-prod-filter" role="search">
		<input type="hidden" name="page" value="<?php echo esc_attr(LEMOMIZ_FD_SLUG); ?>">
		<input type="hidden" name="view" value="products">
		<input type="search" class="lmz-input lmz-list-q" name="ps" value="<?php echo esc_attr(
  	$search
  ); ?>" placeholder="جست‌وجو: نام محصول…" aria-label="جست‌وجوی محصول">
		<div class="lmz-list-actions">
			<button type="submit" class="lmz-btn">جست‌وجو</button>
			<?php if ('' !== $search): ?><a class="lmz-btn lmz-btn-ghost" href="<?php echo esc_url(
	Lemomiz_FD_Admin_App::view_url('products')
); ?>">پاک‌کردن فیلترها</a><?php endif; ?>
		</div>
	</form>
	<div class="lmz-bulk-bar" role="region" aria-label="عملیات گروهی">
		<span class="lmz-bulk-count" aria-live="polite">برای ثبت گروهی هزینه‌ی تولید، محصولات یا تنوع‌ها را تیک بزنید.</span>
		<button type="button" class="lmz-btn lmz-pc-bulk-open" disabled>ثبت هزینه تولید گروهی</button>
		<button type="button" class="lmz-btn lmz-btn-ghost lmz-pc-clear" hidden>لغو انتخاب</button>
	</div>
	<?php if (empty($data['items'])): ?>
		<p class="lmz-muted">محصولی یافت نشد.</p>
	<?php else: ?>
		<?php include LEMOMIZ_FD_DIR . 'templates/partials/products-views.php'; ?>

		<?php if ($data['pages'] > 1): ?>
			<div class="lmz-pagination-bar lmz-list-foot">
				<span class="lmz-muted lmz-tiny">مجموع <?php echo esc_html(
    	Lemomiz_FD_Jalali::to_persian_digits($data['total'])
    ); ?> محصول، صفحه <?php echo esc_html(Lemomiz_FD_Jalali::to_persian_digits($ppage)); ?> از <?php echo esc_html(
 	Lemomiz_FD_Jalali::to_persian_digits($data['pages'])
 ); ?></span>
				<div class="lmz-pagination">
					<?php for ($i = 1; $i <= $data['pages']; $i++): ?>
						<a class="lmz-page-link <?php echo $i === $ppage ? 'is-active' : ''; ?>"
							href="<?php echo esc_url(
       	add_query_arg(
       		['ppage' => $i, 'ps' => $search, 'pp' => $per_page],
       		Lemomiz_FD_Admin_App::view_url('products')
       	)
       ); ?>">
							<?php echo esc_html(Lemomiz_FD_Jalali::to_persian_digits($i)); ?>
						</a>
					<?php endfor; ?>
				</div>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>

<?php
$var_map = [];
foreach ($products_select as $ps) {
	if ('variable' !== $ps['type']) {
		continue;
	}
	$pobj = wc_get_product((int) $ps['id']);
	if (!$pobj) {
		continue;
	}
	foreach ($pobj->get_children() as $vid) {
		$vobj = wc_get_product($vid);
		if ($vobj) {
			$var_map[(int) $ps['id']][] = [
				'id' => (int) $vid,
				'name' => wp_strip_all_tags(wc_get_formatted_variation($vobj, true, false, false))
			];
		}
	}
}
?>
<script type="application/json" id="lmz-var-map"><?php echo wp_json_encode($var_map); ?></script>
<div class="lmz-popup" id="lmz-pop-pcost" hidden>
	<div class="lmz-popup-card lmz-popup-card-wide has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-pcost-title"><?php echo Lemomiz_FD_UI::popup_art(
 	'package'
 ); ?>
		<div class="lmz-popup-head"><h3 id="lmz-pop-pcost-title">هزینه تولید واحد <?php echo Lemomiz_FD_UI::info(
  	'هر تعداد موضوع هزینه که لازم است اضافه کنید؛ جمع ردیف‌ها «هزینه تولید واحد» محسوب می‌شود. این عدد فقط برای محاسبه‌ی سود محصول است و هزینه‌ی واقعی در داشبورد نیست.'
  ); ?></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
		<form id="lmz-pcost-form" class="lmz-ajax-form lmz-form" data-route="product_cost_save">
			<div class="lmz-field">
				<label for="lmz-pcost-product">محصول</label>
				<select name="woo_product_id" id="lmz-pcost-product">
					<option value="0">انتخاب محصول</option>
					<?php foreach ($products_select as $ps): ?>
						<option value="<?php echo esc_attr($ps['id']); ?>"><?php
echo esc_html($ps['name']);
echo $ps['sku'] ? '، ' . esc_html($ps['sku']) : '';
?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="lmz-field" id="lmz-pcost-var-wrap" hidden>
				<label for="lmz-pcost-variation">تنوع</label>
				<select name="variation_id" id="lmz-pcost-variation"><option value="0">همه‌ی تنوع‌ها (هزینه‌ی کلی)</option></select>
			</div>
			<div class="lmz-field lmz-field-wide">
				<label>موضوع‌های هزینه</label>
				<div class="lmz-cost-rows" id="lmz-cost-rows"></div>
				<div class="lmz-cost-foot">
					<button type="button" class="lmz-btn lmz-btn-light lmz-cost-add"><?php echo Lemomiz_FD_UI::icon(
     	'plus'
     ); ?> افزودن موضوع</button>
					<div class="lmz-cost-total">جمع هزینه تولید واحد: <b id="lmz-cost-total">۰</b> <?php echo esc_html($cur); ?></div>
				</div>
				<template id="lmz-cost-row-tpl">
					<div class="lmz-cost-row">
						<input class="lmz-input" type="text" name="cost_title[]" placeholder="موضوع هزینه (مثلاً: مواد اولیه)" aria-label="موضوع هزینه">
						<input class="lmz-input lmz-money lmz-cost-amount" type="text" name="cost_amount[]" inputmode="decimal" placeholder="مبلغ (<?php echo esc_attr(
      	$cur
      ); ?>)" aria-label="مبلغ">
						<button type="button" class="lmz-btn lmz-btn-danger lmz-cost-del lmz-minus-btn" aria-label="حذف این ردیف"><?php echo Lemomiz_FD_UI::icon(
      	'minus',
      	16
      ); ?></button>
					</div>
				</template>
			</div>
			<div class="lmz-field lmz-field-wide"><label>توضیحات</label><textarea class="lmz-textarea" name="internal_note" rows="2" placeholder="توضیح اختیاری"></textarea></div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn">ذخیره هزینه واحد</button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
		</form>
	</div>
</div>

<div class="lmz-popup" id="lmz-pop-pcost-bulk" hidden>
	<div class="lmz-popup-card has-art" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-pcb-title"><?php echo Lemomiz_FD_UI::popup_art(
 	'package'
 ); ?>
		<div class="lmz-popup-head"><h3 id="lmz-pop-pcb-title">هزینه تولید گروهی</h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
		<form id="lmz-pcost-bulk-form" class="lmz-ajax-form lmz-form" data-route="product_cost_bulk_save">
			<div class="lmz-bulk-items" hidden></div>
			<p class="lmz-note lmz-field-wide"><b class="lmz-bulk-sel-label"></b>، این هزینه برای همه‌ی موارد انتخاب‌شده ثبت و جایگزین هزینه‌ی قبلی‌شان می‌شود. بعداً می‌توانید هر کدام را با دکمه‌ی ویرایش (مداد) جداگانه اصلاح کنید.</p>
			<div class="lmz-field lmz-field-wide">
				<label>ردیف‌های هزینه (موضوع + مبلغ)</label>
				<div class="lmz-cost-rows lmz-bulk-rows">
					<div class="lmz-cost-row"><input class="lmz-input" type="text" name="cost_title[]" placeholder="موضوع (مثلاً مواد اولیه)" aria-label="موضوع"><input class="lmz-input lmz-money lmz-bcost-amount" type="text" name="cost_amount[]" inputmode="decimal" placeholder="مبلغ" aria-label="مبلغ"><button type="button" class="lmz-btn lmz-btn-danger lmz-bcost-del lmz-minus-btn" aria-label="حذف ردیف"><?php echo Lemomiz_FD_UI::icon(
     	'minus',
     	16
     ); ?></button></div>
				</div>
				<button type="button" class="lmz-btn lmz-btn-light lmz-bcost-add"><?php echo Lemomiz_FD_UI::icon(
    	'plus'
    ); ?> ردیف هزینه</button>
			</div>
			<div class="lmz-field lmz-field-wide"><div class="lmz-cost-total">جمع هزینه تولید واحد: <b class="lmz-bulk-total">۰</b> <?php echo esc_html(
   	$cur
   ); ?></div></div>
			<div class="lmz-form-actions"><button type="submit" class="lmz-btn">ثبت برای همه</button><button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button></div>
		</form>
	</div>
</div>
<!--lmz-shared:foot-->
<p class="lmz-note"><b>هزینه تولید موجودی</b> = هزینه‌ی تولید واحد × موجودی، برای هر محصول و هر تنوع جداگانه (تنوعی که هزینه‌ی خودش را ندارد از هزینه‌ی کلی محصول استفاده می‌کند). برای ثبت گروهی، محصولات یا تنوع‌ها را تیک بزنید و «ثبت هزینه تولید گروهی» را بزنید؛ بعد هر کدام را با دکمه‌ی ویرایش (مداد) کنار هزینه جداگانه اصلاح کنید. <b>ارزش محصولات موجود</b> = قیمت فروش × موجودی.</p>
<!--/lmz-shared-->

<?php
$ws_tiers = Lemomiz_FD_WooCommerce_Reader::wholesale_tiers();
$ws_cfg = Lemomiz_FD_WooCommerce_Reader::wholesale_cfg();
if (!$ws_tiers) {
	$ws_tiers = [['min' => 50, 'pct' => 20]];
}
?>
<div class="lmz-popup" id="lmz-pop-wholesale" hidden>
	<div class="lmz-popup-card has-art lmz-popup-card-wide" role="dialog" aria-modal="true" aria-labelledby="lmz-pop-ws-title"><?php echo Lemomiz_FD_UI::popup_art(
 	'package'
 ); ?>
		<div class="lmz-popup-head"><h3 id="lmz-pop-ws-title">فروش عمده و کاتالوگ PDF <?php echo Lemomiz_FD_UI::info(
  	'هر پله یعنی «از این تعداد به بالا، این درصد تخفیف». قیمت عمده‌ی هر محصول از قیمت فعلی روی سایت حساب می‌شود. کاتالوگ PDF در اندازه‌ی A4 با صفحه‌ی جلد، تاریخ صدور و اعتبار یک‌هفته‌ای ساخته می‌شود.'
  ); ?></h3><button type="button" class="lmz-popup-close" aria-label="بستن">×</button></div>
		<form id="lmz-ws-form" class="lmz-ajax-form lmz-form" data-route="wholesale_save">
			<div class="lmz-field lmz-field-wide">
				<span class="lmz-field-label">پله‌های تخفیف</span>
				<div class="lmz-ws-tiers">
					<?php foreach ($ws_tiers as $t): ?>
						<div class="lmz-ws-tier">
							<label><span>از</span><input class="lmz-input" type="text" inputmode="numeric" name="ws_min[]" value="<?php echo esc_attr(
       	(int) $t['min']
       ); ?>" aria-label="حداقل تعداد"><span>عدد به بالا</span></label>
							<label><input class="lmz-input" type="text" inputmode="decimal" name="ws_pct[]" value="<?php echo esc_attr(
       	(float) $t['pct']
       ); ?>" aria-label="درصد تخفیف"><span>٪ تخفیف</span></label>
							<button type="button" class="lmz-icon-btn lmz-icon-danger lmz-ws-del" aria-label="حذف این پله"><?php echo Lemomiz_FD_UI::icon(
       	'trash',
       	14
       ); ?></button>
						</div>
					<?php endforeach; ?>
				</div>
				<button type="button" class="lmz-btn lmz-btn-light lmz-btn-sm lmz-ws-add"><?php echo Lemomiz_FD_UI::icon(
    	'plus',
    	14
    ); ?> پله‌ی جدید</button>
			</div>
			<div class="lmz-field"><label for="lmz-ws-title">نام برند روی کاتالوگ</label><input class="lmz-input" id="lmz-ws-title" type="text" name="ws_title" value="<?php echo esc_attr(
   	$ws_cfg['title']
   ); ?>"></div>
			<div class="lmz-field"><label for="lmz-ws-phone">تلفن / واتس‌اپ</label><input class="lmz-input" id="lmz-ws-phone" type="text" name="ws_phone" inputmode="tel" value="<?php echo esc_attr(
   	$ws_cfg['phone']
   ); ?>"></div>
			<div class="lmz-field"><label for="lmz-ws-web">وب‌سایت</label><input class="lmz-input" id="lmz-ws-web" type="text" name="ws_web" dir="ltr" value="<?php echo esc_attr(
   	$ws_cfg['web']
   ); ?>"></div>
			<div class="lmz-field"><label for="lmz-ws-ig">اینستاگرام</label><input class="lmz-input" id="lmz-ws-ig" type="text" name="ws_instagram" dir="ltr" value="<?php echo esc_attr(
   	$ws_cfg['instagram']
   ); ?>"></div>
			<div class="lmz-field"><label for="lmz-ws-tg">تلگرام / بله</label><input class="lmz-input" id="lmz-ws-tg" type="text" name="ws_telegram" dir="ltr" value="<?php echo esc_attr(
   	$ws_cfg['telegram']
   ); ?>"></div>
			<div class="lmz-field lmz-field-wide"><label for="lmz-ws-note">یادداشت روی جلد (اختیاری)</label><textarea class="lmz-textarea" id="lmz-ws-note" name="ws_note" rows="2" placeholder="مثلاً: ارسال رایگان برای سفارش‌های بالای ۱۰۰ عدد"><?php echo esc_textarea(
   	$ws_cfg['note']
   ); ?></textarea></div>
			<div class="lmz-field lmz-field-wide">
				<span class="lmz-field-label">محصولات کاتالوگ</span>
				<div class="lmz-seg lmz-seg-real" role="radiogroup" aria-label="محصولات کاتالوگ">
					<label class="lmz-seg-opt"><input type="radio" name="ws_scope" value="all" checked><span><b>همه‌ی محصولات منتشرشده</b><small>تا ۳۰۰ محصول</small></span></label>
					<label class="lmz-seg-opt"><input type="radio" name="ws_scope" value="selected"><span><b>فقط انتخاب‌شده‌ها</b><small class="lmz-ws-selcount">از فهرست یا کارت‌ها تیک بزنید</small></span></label>
				</div>
			</div>
			<div class="lmz-form-actions">
				<button type="button" class="lmz-btn lmz-ws-pdf"><?php echo Lemomiz_FD_UI::icon(
    	'download',
    	15
    ); ?> ذخیره و ساخت PDF</button>
				<button type="submit" class="lmz-btn lmz-btn-light">فقط ذخیره</button>
				<button type="button" class="lmz-btn lmz-btn-ghost lmz-popup-close">انصراف</button>
			</div>
		</form>
	</div>
</div>
