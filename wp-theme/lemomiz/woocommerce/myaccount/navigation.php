<?php
/**
 * Account navigation (sticky list).
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_navigation' );
?>
<nav class="woocommerce-MyAccount-navigation" aria-label="حساب کاربری">
	<ul class="account-nav">
		<?php foreach ( wc_get_account_menu_items() as $lmz_ep => $lmz_label ) : ?>
			<li><a class="<?php echo wc_is_current_account_menu_item( $lmz_ep ) ? 'active' : ''; ?>" href="<?php echo esc_url( wc_get_account_endpoint_url( $lmz_ep ) ); ?>"<?php echo wc_is_current_account_menu_item( $lmz_ep ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $lmz_label ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</nav>
<?php
do_action( 'woocommerce_after_account_navigation' );
