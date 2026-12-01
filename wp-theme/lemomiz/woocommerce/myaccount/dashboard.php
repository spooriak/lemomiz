<?php
/**
 * My account dashboard as separate cards: greeting, recent orders, addresses, details.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

$lmz_user = wp_get_current_user();
if ( ! lmz( 'acc_cards' ) ) {
	echo '<p>سلام <b>' . esc_html( $lmz_user->display_name ) . '</b>. ' . esc_html( lmz( 'acc_hello' ) ) . '</p>';
	do_action( 'woocommerce_account_dashboard' );
	return;
}
$lmz_orders = wc_get_orders(
	array(
		'customer_id' => get_current_user_id(),
		'limit'       => max( 1, (int) lmz( 'acc_recent' ) ),
		'orderby'     => 'date',
		'order'       => 'DESC',
	)
);
$lmz_cards  = '';
$lmz_modals = '';
foreach ( $lmz_orders as $o ) {
	$lmz_cards .= lmz_order_card( $o );
	if ( lmz( 'acc_modal' ) ) {
		$lmz_modals .= lmz_order_modal( $o );
	}
}
$lmz_cust = new WC_Customer( get_current_user_id() );
?>
<div class="acc-cards">
	<section class="acc-card" id="dashboard"><h2>سلام، <b><?php echo esc_html( $lmz_user->display_name ); ?></b></h2><p class="muted"><?php echo esc_html( lmz( 'acc_hello' ) ); ?> <a href="<?php echo esc_url( wc_logout_url() ); ?>">خروج از حساب</a></p></section>

	<section class="acc-card" id="orders"><div class="acc-card-head"><h2>سفارش‌های اخیر</h2><a class="btn-text" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>">همه سفارش‌ها ←</a></div>
		<?php echo $lmz_cards ? '<div class="order-cards">' . $lmz_cards . '</div>' : '<p class="muted">هنوز سفارشی ثبت نکرده‌اید. <a href="' . esc_url( lmz_shop_url() ) . '">رفتن به فروشگاه ←</a></p>'; // phpcs:ignore ?>
	</section>

	<section class="acc-card" id="address"><div class="acc-card-head"><h2>آدرس‌ها</h2><a class="btn-text" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-address' ) ); ?>">مدیریت آدرس‌ها ←</a></div>
		<div class="addr-cards">
			<?php
			foreach ( array( 'shipping' => 'آدرس ارسال', 'billing' => 'آدرس صورتحساب' ) as $lmz_k => $lmz_label ) {
				$lmz_addr = wc_get_account_formatted_address( $lmz_k );
				echo '<div class="addr"><b>' . esc_html( $lmz_label ) . '</b><p' . ( $lmz_addr ? '' : ' class="muted"' ) . '>' . ( $lmz_addr ? wp_kses_post( $lmz_addr ) : 'هنوز ثبت نشده است.' ) . '</p><a class="btn-text" href="' . esc_url( wc_get_endpoint_url( 'edit-address', $lmz_k ) ) . '">ویرایش</a></div>'; // phpcs:ignore
			}
			?>
		</div>
	</section>

	<section class="acc-card" id="details"><div class="acc-card-head"><h2>جزئیات حساب</h2><a class="btn-text" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>">ویرایش ←</a></div>
		<div class="addr-cards"><div class="addr"><b>نام</b><p><?php echo esc_html( trim( $lmz_cust->get_first_name() . ' ' . $lmz_cust->get_last_name() ) ? trim( $lmz_cust->get_first_name() . ' ' . $lmz_cust->get_last_name() ) : $lmz_user->display_name ); ?></p></div>
		<div class="addr"><b>ایمیل و موبایل</b><p dir="ltr" style="text-align:right"><?php echo esc_html( $lmz_user->user_email ); ?><br><?php echo esc_html( lmz_fa( $lmz_cust->get_billing_phone() ) ); ?></p></div></div>
	</section>
</div>
<?php
echo $lmz_modals; // phpcs:ignore
do_action( 'woocommerce_account_dashboard' );
