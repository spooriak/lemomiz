<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $cur = Lemomiz_FD_Settings::get( 'currency_label', 'تومان' ); ?>

<div class="lmz-section-bar">
	<h3 class="lmz-section-title">سفارشات، <?php echo esc_html( Lemomiz_FD_Jalali::$months[ $jm ] . ' ' . Lemomiz_FD_Jalali::to_persian_digits( $jy ) ); ?></h3>
</div>

<?php
include LEMOMIZ_FD_DIR . 'templates/partials/popup-invoice.php'; if ( ! Lemomiz_FD_WooCommerce_Reader::is_active() ) { echo '<div class="lmz-alert lmz-alert-warn">ووکامرس فعال نیست؛ فروشی برای نمایش وجود ندارد.</div>'; return; } $sales = Lemomiz_FD_WooCommerce_Reader::get_month_sales( $jy, $jm ); $orders = $sales['orders']; if ( empty( $orders ) ) { echo '<div class="lmz-panel"><p class="lmz-muted">سفارشی در این ماه ثبت نشده است.</p></div>'; return; } usort( $orders, function ( $a, $b ) { return strcmp( $b['date'], $a['date'] ); } ); $inv_nums = Lemomiz_FD_Invoice::numbers_for( wp_list_pluck( $orders, 'id' ) ); $pm = array(); $pm_key = array(); $statuses = array(); foreach ( $orders as $o ) { $t = $o['payment_title'] ? $o['payment_title'] : 'نامشخص'; if ( ! isset( $pm[ $t ] ) ) { $pm[ $t ] = array( 'total' => 0.0, 'count' => 0 ); $pm_key[ $t ] = 'p' . count( $pm_key ); } $pm[ $t ]['total'] += (float) $o['total']; $pm[ $t ]['count']++; $statuses[ (string) $o['status_key'] ] = (string) $o['status']; } uasort( $pm, function ( $a, $b ) { return $b['total'] <=> $a['total']; } ); $status_class = array( 'processing' => 'lmz-st-processing', 'completed' => 'lmz-st-completed', 'delivery-tipax' => 'lmz-st-tipax', 'delivery-courier' => 'lmz-st-courier', 'delivery-post' => 'lmz-st-post', 'bslm-completed' => 'lmz-st-bslm', ); ?>
<div class="lmz-sales-wrap lmz-sf-wrap" data-noun="سفارش" data-currency="<?php echo esc_attr( $cur ); ?>">
	<div class="lmz-cards lmz-cards-compact">
		<div class="lmz-card lmz-card-revenue">
			<div class="lmz-card-label">درآمد کل ماه</div>
			<div class="lmz-card-value"><?php echo esc_html( Lemomiz_FD_Jalali::money( $sales['total_revenue'] ) ); ?> <small><?php echo esc_html( $cur ); ?></small></div>
			<div class="lmz-card-sub"><?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( $sales['order_count'] ) ); ?> سفارش</div>
		</div>
		<?php foreach ( $pm as $title => $info ) : ?>
			<button type="button" class="lmz-card lmz-card-filter" data-sf-pm="<?php echo esc_attr( $pm_key[ $title ] ); ?>" aria-pressed="false" title="نمایش فقط سفارش‌های این روش پرداخت">
				<span class="lmz-card-label"><?php echo esc_html( $title ); ?></span>
				<span class="lmz-card-value"><?php echo esc_html( Lemomiz_FD_Jalali::money( $info['total'] ) ); ?> <small><?php echo esc_html( $cur ); ?></small></span>
				<span class="lmz-card-sub"><?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( $info['count'] ) ); ?> سفارش</span>
			</button>
		<?php endforeach; ?>
	</div>

	<div class="lmz-panel lmz-list">
		<div class="lmz-panel-head lmz-sales-head lmz-list-head">
			<h3>فهرست سفارش‌ها</h3>
			<span class="lmz-sales-count" aria-live="polite"></span>
		</div>
		<div class="lmz-bulk-bar lmz-label-bar" role="region" aria-label="چاپ برچسب آدرس">
			<span class="lmz-bulk-count lmz-label-count" aria-live="polite">سفارش‌ها را تیک بزنید؛ می‌توانید از چند ماه انتخاب کنید و همه را یک‌جا چاپ کنید.</span>
			<button type="button" class="lmz-btn lmz-label-print" disabled><?php echo Lemomiz_FD_UI::icon( 'download', 15 ); ?> چاپ آدرس (PDF)</button>
			<button type="button" class="lmz-btn lmz-btn-ghost lmz-label-clear" hidden>لغو انتخاب</button>
			<form class="lmz-invoice-find" role="search" aria-label="فاکتور با شماره سفارش">
				<input type="text" class="lmz-input lmz-invoice-find-id" inputmode="numeric" placeholder="شناسه سفارش (حتی در انتظار پرداخت)" aria-label="شناسه سفارش">
				<button type="submit" class="lmz-btn lmz-btn-light"><?php echo Lemomiz_FD_UI::icon( 'receipt', 15 ); ?> فاکتور</button>
			</form>
		</div>
		<div class="lmz-list-tools lmz-sales-tools" role="search">
			<input type="search" class="lmz-input lmz-sf-q lmz-list-q" placeholder="جست‌وجو: شماره، مشتری، محصول…" aria-label="جست‌وجو در سفارش‌ها">
			<select class="lmz-select lmz-sf-pm" aria-label="روش پرداخت">
				<option value="">همه‌ی روش‌های پرداخت</option>
				<?php foreach ( $pm as $title => $info ) : ?><option value="<?php echo esc_attr( $pm_key[ $title ] ); ?>"><?php echo esc_html( $title ); ?></option><?php endforeach; ?>
			</select>
			<select class="lmz-select lmz-sf-st" aria-label="وضعیت سفارش">
				<option value="">همه‌ی وضعیت‌ها</option>
				<?php foreach ( $statuses as $sk => $sl ) : ?><option value="<?php echo esc_attr( $sk ); ?>"><?php echo esc_html( $sl ); ?></option><?php endforeach; ?>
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
		<table class="lmz-table lmz-sf-table">
			<thead>
				<tr>
					<th class="lmz-sel-col"><input type="checkbox" class="lmz-lbl-all" aria-label="انتخاب همه‌ی سفارش‌های نمایش‌داده‌شده"></th>
					<th>شماره</th>
					<th><button type="button" class="lmz-th-sort" data-sort="date">تاریخ</button></th>
					<th>مشتری</th><th>اقلام</th>
					<th><button type="button" class="lmz-th-sort" data-sort="total">مبلغ کل</button></th>
					<th>روش پرداخت</th><th>وضعیت</th><th></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $orders as $o ) : $items_txt = array(); foreach ( $o['items'] as $it ) { $items_txt[] = $it['name'] . ' × ' . Lemomiz_FD_Jalali::to_persian_digits( $it['qty'] ); } $pt = $o['payment_title'] ? $o['payment_title'] : 'نامشخص'; $st_cls = isset( $status_class[ $o['status_key'] ] ) ? $status_class[ $o['status_key'] ] : 'lmz-chip-muted'; $q = function_exists( 'mb_strtolower' ) ? mb_strtolower( $o['number'] . ' ' . $o['customer_name'] . ' ' . implode( ' ', $items_txt ) . ' ' . $pt ) : strtolower( $o['number'] . ' ' . $o['customer_name'] . ' ' . implode( ' ', $items_txt ) . ' ' . $pt ); ?>
				<tr class="lmz-sf-row" data-pm="<?php echo esc_attr( $pm_key[ $pt ] ); ?>" data-st="<?php echo esc_attr( $o['status_key'] ); ?>" data-total="<?php echo esc_attr( (float) $o['total'] ); ?>" data-ts="<?php echo esc_attr( strtotime( $o['date'] ) ); ?>" data-q="<?php echo esc_attr( $q ); ?>">
					<td class="lmz-sel-col"><input type="checkbox" class="lmz-lbl-sel" value="<?php echo esc_attr( (int) $o['id'] ); ?>" data-ym="<?php echo esc_attr( (int) $jy * 100 + (int) $jm ); ?>" aria-label="<?php echo esc_attr( 'انتخاب سفارش ' . $o['number'] ); ?>"></td>
					<td>#<?php echo esc_html( Lemomiz_FD_Jalali::to_persian_digits( $o['number'] ) ); ?></td>
					<td><?php echo esc_html( Lemomiz_FD_Jalali::to_shamsi_string( $o['date'] ) ); ?></td>
					<td><?php echo esc_html( $o['customer_name'] ? $o['customer_name'] : '-' ); ?></td>
					<td class="lmz-items-cell"><?php echo esc_html( implode( '، ', $items_txt ) ); ?></td>
					<td><?php echo esc_html( Lemomiz_FD_Jalali::money( $o['total'] ) ); ?></td>
					<td><?php echo esc_html( $pt ); ?></td>
					<td><span class="lmz-chip <?php echo esc_attr( $st_cls ); ?>"><?php echo esc_html( $o['status'] ); ?></span></td>
					<td class="lmz-actions">
						<?php $o_inv = $inv_nums[ (int) $o['id'] ] ?? array(); ?>
						<button type="button" class="lmz-icon-btn lmz-invoice-open <?php echo $o_inv ? 'has-doc' : ''; ?>" data-id="<?php echo esc_attr( (int) $o['id'] ); ?>" title="<?php echo esc_attr( $o_inv ? 'فاکتور: ' . implode( '، ', $o_inv ) : 'صدور فاکتور' ); ?>" aria-label="فاکتور سفارش <?php echo esc_attr( $o['number'] ); ?>"><?php echo Lemomiz_FD_UI::icon( 'receipt', 16 ); ?></button>
						<button type="button" class="lmz-icon-btn lmz-order-view" data-order="<?php echo esc_attr( wp_json_encode( $o ) ); ?>" title="مشاهده سفارش" aria-label="مشاهده سفارش"><?php echo Lemomiz_FD_UI::icon( 'eye', 16 ); ?></button>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<p class="lmz-muted lmz-sf-empty" hidden>سفارشی با این فیلترها پیدا نشد.</p>
		<div class="lmz-sf-more-wrap"><button type="button" class="lmz-btn lmz-btn-light lmz-sf-more" hidden>نمایش بیشتر</button></div>
	</div>
</div>
<!--lmz-shared:foot-->
<p class="lmz-note">زیر نام هر ماه، جمع فروش آن ماه (به میلیون) آمده است. کارت‌ها جمع فروش هر روش پرداخت را نشان می‌دهند؛ با زدن روی هر کارت فقط سفارش‌های همان روش پرداخت در فهرست می‌ماند (دوباره بزنید تا فیلتر برداشته شود). جست‌وجو، وضعیت و مرتب‌سازی هم بدون بارگذاری دوباره‌ی صفحه اعمال می‌شوند.</p>
<!--/lmz-shared-->
