<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $cur = Lemomiz_FD_Settings::get( 'currency_label', 'تومان' ); if ( ! Lemomiz_FD_WooCommerce_Reader::is_active() ) { echo '<div class="lmz-alert lmz-alert-warn">ووکامرس فعال نیست؛ داده‌ی مشتری وجود ندارد.</div>'; return; } $f_search = isset( $_GET['f_search'] ) ? sanitize_text_field( wp_unslash( $_GET['f_search'] ) ) : ''; $f_state = isset( $_GET['f_state'] ) ? sanitize_text_field( wp_unslash( $_GET['f_state'] ) ) : ''; $f_pm = isset( $_GET['f_pm'] ) ? sanitize_text_field( wp_unslash( $_GET['f_pm'] ) ) : ''; $f_source = isset( $_GET['f_source'] ) ? sanitize_text_field( wp_unslash( $_GET['f_source'] ) ) : ''; $f_repeat = isset( $_GET['f_repeat'] ) ? sanitize_key( wp_unslash( $_GET['f_repeat'] ) ) : ''; $f_status = isset( $_GET['f_status'] ) ? sanitize_key( wp_unslash( $_GET['f_status'] ) ) : ''; $f_product = isset( $_GET['f_product'] ) ? sanitize_text_field( wp_unslash( $_GET['f_product'] ) ) : ''; $f_from = isset( $_GET['f_from'] ) ? sanitize_text_field( wp_unslash( $_GET['f_from'] ) ) : ''; $f_to = isset( $_GET['f_to'] ) ? sanitize_text_field( wp_unslash( $_GET['f_to'] ) ) : ''; $from_g = $f_from ? Lemomiz_FD_Jalali::shamsi_input_to_gregorian( $f_from ) : ''; $to_g = $f_to ? Lemomiz_FD_Jalali::shamsi_input_to_gregorian( $f_to ) : ''; $filters = array( 'search' => $f_search, 'state' => $f_state, 'payment_method' => $f_pm, 'source' => $f_source, 'repeat' => $f_repeat, 'from' => $from_g, 'to' => $to_g, 'status' => $f_status ? ( 0 === strpos( $f_status, 'wc-' ) ? $f_status : 'wc-' . $f_status ) : '', ); if ( ! $from_g && ! $to_g ) { list( $cy ) = Lemomiz_FD_Jalali::current_shamsi(); $yr = Lemomiz_FD_Jalali::shamsi_year_range( $cy ); $filters['from'] = substr( $yr['start'], 0, 10 ); $filters['to'] = substr( $yr['end'], 0, 10 ); } $data = Lemomiz_FD_Customers::analyze( 0, $filters, ! empty( $ctx['refresh'] ) ); $states = Lemomiz_FD_Customers::iran_states(); $wc_statuses = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array(); $product_set = array(); foreach ( $data['customers'] as $c ) { foreach ( array_keys( $c['products'] ) as $pn ) { $product_set[ $pn ] = true; } } ksort( $product_set ); $cust_list = $data['customers']; if ( '' !== $f_product ) { $cust_list = array_filter( $cust_list, function ( $c ) use ( $f_product ) { return isset( $c['products'][ $f_product ] ); } ); } usort( $cust_list, function ( $a, $b ) { return strcmp( (string) $b['last_date'], (string) $a['last_date'] ); } ); $cpp = isset( $_GET['cpp'] ) ? (int) $_GET['cpp'] : 20; if ( ! in_array( $cpp, array( 20, 50, 100 ), true ) ) { $cpp = 20; } $ctotal = count( $cust_list ); $cpages = max( 1, (int) ceil( $ctotal / $cpp ) ); $cpage = isset( $_GET['cpage'] ) ? max( 1, (int) $_GET['cpage'] ) : 1; if ( $cpage > $cpages ) { $cpage = $cpages; } $page_rows = array_slice( $cust_list, ( $cpage - 1 ) * $cpp, $cpp ); $pg_base = array( 'page' => LEMOMIZ_FD_SLUG, 'view' => 'customers', 'f_search' => $f_search, 'f_product' => $f_product, 'f_from' => $f_from, 'f_to' => $f_to, 'f_state' => $f_state, 'f_pm' => $f_pm, 'f_source' => $f_source, 'f_repeat' => $f_repeat, 'f_status' => $f_status, 'cpp' => $cpp, ); ?>

<div class="lmz-kpi-row">
	<div class="lmz-kpi lmz-kpi-brand"><span class="lmz-kpi-ico"><?php echo Lemomiz_FD_UI::icon( 'users', 18 ); ?></span><div><span class="lmz-kpi-label">تعداد مشتریان</span><b class="lmz-kpi-value"><?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( count( $cust_list ) ) ); ?></b></div></div>
	<div class="lmz-kpi lmz-kpi-transfer"><span class="lmz-kpi-ico"><?php echo Lemomiz_FD_UI::icon( 'bag', 18 ); ?></span><div><span class="lmz-kpi-label">مجموع سفارش‌ها</span><b class="lmz-kpi-value"><?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( $data['totals']['orders'] ) ); ?></b></div></div>
	<div class="lmz-kpi lmz-kpi-salary"><span class="lmz-kpi-ico"><?php echo Lemomiz_FD_UI::icon( 'wallet', 18 ); ?></span><div><span class="lmz-kpi-label">مجموع خرید</span><b class="lmz-kpi-value"><?php echo esc_html( Lemomiz_FD_Jalali::money( $data['totals']['revenue'] ) ); ?> <small><?php echo esc_html( $cur ); ?></small></b></div></div>
</div>

<div class="lmz-panel lmz-list">
	<div class="lmz-list-head">
		<h3>فهرست مشتریان <small class="lmz-list-count"><?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( $ctotal ) ); ?> مشتری</small></h3>
		<div class="lmz-list-head-tools">
			<select name="cpp" form="lmz-cust-filter" class="lmz-select lmz-list-pp" aria-label="تعداد در هر صفحه" onchange="this.form.submit()">
				<?php foreach ( array( 20, 50, 100 ) as $opt ) : ?>
					<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $cpp, $opt ); ?>><?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( $opt ) ); ?> در هر صفحه</option>
				<?php endforeach; ?>
			</select>
		</div>
	</div>
	<form method="get" class="lmz-list-tools" id="lmz-cust-filter" role="search">
		<input type="hidden" name="page" value="<?php echo esc_attr( LEMOMIZ_FD_SLUG ); ?>">
		<input type="hidden" name="view" value="customers">
		<input type="search" class="lmz-input lmz-list-q" name="f_search" value="<?php echo esc_attr( $f_search ); ?>" placeholder="جست‌وجو: نام، ایمیل، تلفن…" aria-label="جست‌وجو در مشتریان">
		<select name="f_product" class="lmz-select" aria-label="محصول خریداری‌شده">
			<option value="">همه‌ی محصولات</option>
			<?php foreach ( array_keys( $product_set ) as $pn ) : ?>
				<option value="<?php echo esc_attr( $pn ); ?>" <?php selected( $f_product, $pn ); ?>><?php echo esc_html( $pn ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="f_state" class="lmz-select" aria-label="استان">
			<option value="">همه‌ی استان‌ها</option>
			<?php foreach ( $states as $code => $name ) : ?>
				<option value="<?php echo esc_attr( $name ); ?>" <?php selected( $f_state, $name ); ?>><?php echo esc_html( $name ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="f_pm" class="lmz-select" aria-label="روش پرداخت">
			<option value="">همه‌ی روش‌های پرداخت</option>
			<?php foreach ( array_keys( $data['payment_methods'] ) as $pm ) : ?>
				<option value="<?php echo esc_attr( $pm ); ?>" <?php selected( $f_pm, $pm ); ?>><?php echo esc_html( $pm ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="f_source" class="lmz-select" aria-label="منبع جذب">
			<option value="">همه‌ی منابع جذب</option>
			<?php foreach ( array_keys( $data['sources'] ) as $src ) : ?>
				<option value="<?php echo esc_attr( $src ); ?>" <?php selected( $f_source, $src ); ?>><?php echo esc_html( $src ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="f_repeat" class="lmz-select" aria-label="تکرار خرید">
			<option value="">همه‌ی مشتریان</option>
			<option value="repeat" <?php selected( $f_repeat, 'repeat' ); ?>>مشتری تکراری (۲+)</option>
			<option value="single" <?php selected( $f_repeat, 'single' ); ?>>تک‌خرید</option>
		</select>
		<select name="f_status" class="lmz-select" aria-label="وضعیت سفارش">
			<option value="">همه‌ی وضعیت‌های معتبر</option>
			<?php foreach ( $wc_statuses as $sk => $sl ) : ?>
				<option value="<?php echo esc_attr( $sk ); ?>" <?php selected( $filters['status'], $sk ); ?>><?php echo esc_html( $sl ); ?></option>
			<?php endforeach; ?>
		</select>
		<input class="lmz-input lmz-date" type="text" name="f_from" id="lmz-cust-from" autocomplete="off" placeholder="از تاریخ" aria-label="از تاریخ" value="<?php echo esc_attr( $f_from ); ?>" readonly>
		<input class="lmz-input lmz-date" type="text" name="f_to" id="lmz-cust-to" autocomplete="off" placeholder="تا تاریخ" aria-label="تا تاریخ" value="<?php echo esc_attr( $f_to ); ?>" readonly>
		<div class="lmz-list-actions">
			<button type="submit" class="lmz-btn">اعمال</button>
			<a class="lmz-btn lmz-btn-ghost" href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'customers' ) ); ?>">پاک‌کردن فیلترها</a>
		</div>
	</form>
	<div class="lmz-pill-row lmz-list-pills lmz-quick-ranges" role="group" aria-label="بازه‌ی سریع">
		<button type="button" class="lmz-pill lmz-quick" data-range="this_month">این ماه</button>
		<button type="button" class="lmz-pill lmz-quick" data-range="last_month">ماه گذشته</button>
		<button type="button" class="lmz-pill lmz-quick" data-range="this_year">امسال</button>
		<button type="button" class="lmz-pill lmz-quick" data-range="last_year">سال گذشته</button>
	</div>
	<?php if ( empty( $cust_list ) ) : ?>
		<p class="lmz-muted">مشتری‌ای با این فیلترها یافت نشد.</p>
	<?php else : ?>
		<div class="lmz-table-scroll">
		<table class="lmz-table">
			<thead><tr><th>نام</th><th>شماره تماس</th><th>استان / شهر</th><th>مجموع خرید</th><th>آخرین سفارش</th><th>روش پرداخت</th><th>منبع جذب</th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $page_rows as $c ) : ?>
				<?php
 $pm_list = ! empty( $c['payment_methods'] ) ? implode( '، ', array_keys( $c['payment_methods'] ) ) : '-'; $loc = trim( $c['state'] . ( $c['city'] ? ' / ' . $c['city'] : '' ) ); $items = array(); foreach ( $c['products'] as $pn => $qty ) { $items[] = array( 'name' => $pn, 'qty' => $qty ); } $cjson = wp_json_encode( array( 'number' => $c['name'] ? $c['name'] : $c['email'], 'is_customer' => 1, 'date' => $c['last_date'], 'customer_name' => $c['name'], 'phone' => $c['phone'], 'email' => $c['email'], 'state' => $c['state'], 'city' => $c['city'], 'address_1' => isset( $c['address_1'] ) ? $c['address_1'] : '', 'address_2' => isset( $c['address_2'] ) ? $c['address_2'] : '', 'postcode' => isset( $c['postcode'] ) ? $c['postcode'] : '', 'items' => $items, 'total' => $c['revenue'], 'orders_count' => $c['orders'], 'payment_title' => $pm_list, 'source' => $c['source'], ) ); ?>
				<tr>
					<td><?php echo esc_html( $c['name'] ? $c['name'] : '-' ); ?></td>
					<td><?php echo esc_html( $c['phone'] ? Lemomiz_FD_Jalali::to_persian_digits( $c['phone'] ) : '-' ); ?></td>
					<td><?php echo esc_html( $loc ? $loc : '-' ); ?></td>
					<td><?php echo esc_html( Lemomiz_FD_Jalali::money( $c['revenue'] ) ); ?></td>
					<td><?php echo esc_html( $c['last_date'] ? Lemomiz_FD_Jalali::to_shamsi_string( $c['last_date'] ) : '-' ); ?></td>
					<td class="lmz-items-cell"><?php echo esc_html( $pm_list ); ?></td>
					<td><?php echo esc_html( $c['source'] ? $c['source'] : 'نامشخص' ); ?></td>
					<td class="lmz-actions">
						<button type="button" class="lmz-icon-btn lmz-order-view" data-order="<?php echo esc_attr( $cjson ); ?>" title="مشاهده سفارش‌ها">👁</button>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>

		<?php if ( $cpages > 1 ) : ?>
			<div class="lmz-pagination-bar lmz-list-foot">
				<span class="lmz-muted lmz-tiny">مجموع <?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( $ctotal ) ); ?> مشتری، صفحه <?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( $cpage ) ); ?> از <?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( $cpages ) ); ?></span>
				<div class="lmz-pagination">
					<?php for ( $i = 1; $i <= $cpages; $i++ ) : ?>
						<a class="lmz-page-link <?php echo $i === $cpage ? 'is-active' : ''; ?>"
							href="<?php echo esc_url( add_query_arg( array_merge( $pg_base, array( 'cpage' => $i ) ), admin_url( 'admin.php' ) ) ); ?>">
							<?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( $i ) ); ?>
						</a>
					<?php endfor; ?>
				</div>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
