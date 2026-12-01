<?php
/**
 * Not found.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container e404"><div class="big">۴۰۴</div><h1>صفحه مورد نظر پیدا نشد</h1><p class="muted">ممکن است آدرس تغییر کرده باشد. از جستجو یا لینک‌های زیر استفاده کنید.</p>
	<div class="flex" style="justify-content:center;margin-top:20px;flex-wrap:wrap"><a class="btn-dark" href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a><a class="btn-line" href="<?php echo esc_url( lmz_shop_url() ); ?>">فروشگاه</a><button class="btn-line" data-open="search"><?php echo lmz_icon( 'search' ); // phpcs:ignore ?> جستجو</button></div></div>
<?php
if ( function_exists( 'wc_get_product' ) ) {
	$lmz_best = lmz_products( array_slice( lmz_list( 'home_best' ), 0, 4 ) );
	if ( $lmz_best ) {
		echo '<section class="sec sand"><div class="container">' . lmz_sec_title( 'پرفروش‌ترین‌ها' ) . lmz_grid( $lmz_best ) . '</div></section>'; // phpcs:ignore
	}
}
get_footer();
