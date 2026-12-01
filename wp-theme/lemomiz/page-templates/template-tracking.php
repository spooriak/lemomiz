<?php
/**
 * Template Name: پیگیری سفارش
 * Order tracking form (WooCommerce) plus every contact channel.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container">
	<?php echo lmz_simple_head( get_the_title(), 'شماره سفارش و ایمیلی که هنگام خرید وارد کرده‌اید را بنویسید.' ); // phpcs:ignore ?>
	<?php if ( is_user_logged_in() && function_exists( 'wc_get_account_endpoint_url' ) ) : ?>
	<div class="notice" style="max-width:560px;margin:0 auto 20px">سفارش‌های شما در <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><b>حساب کاربری، بخش سفارش‌ها</b></a> هم قابل مشاهده است.</div>
	<?php endif; ?>
	<div class="track-box wc-page">
		<?php
		while ( have_posts() ) {
			the_post();
			$lmz_c = get_the_content();
			echo has_shortcode( $lmz_c, 'woocommerce_order_tracking' ) ? apply_filters( 'the_content', $lmz_c ) : do_shortcode( '[woocommerce_order_tracking]' ); // phpcs:ignore
		}
		?>
	</div>
</div>
<?php
if ( lmz( 'ch_on_tracking' ) ) {
	echo lmz_contact_channels(); // phpcs:ignore
}
echo '<div style="height:72px"></div>';
get_footer();
