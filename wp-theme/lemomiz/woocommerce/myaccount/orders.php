<?php
/**
 * Orders as cards; "نمایش جزئیات" opens a modal with items, totals, address and tracking code.
 *
 * @package Lemomiz
 * @var bool $has_orders
 * @var object $customer_orders
 * @var int $current_page
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_orders', $has_orders );

if ( $has_orders ) :
	$lmz_cards  = '';
	$lmz_modals = '';
	foreach ( $customer_orders->orders as $lmz_o ) {
		$lmz_o = wc_get_order( $lmz_o );
		if ( ! $lmz_o ) {
			continue;
		}
		$lmz_cards .= lmz_order_card( $lmz_o );
		if ( lmz( 'acc_modal' ) ) {
			$lmz_modals .= lmz_order_modal( $lmz_o );
		}
	}
	?>
	<section class="acc-card" id="orders"><div class="acc-card-head"><h2>سفارش‌های من</h2></div><div class="order-cards"><?php echo $lmz_cards; // phpcs:ignore ?></div>
	<?php if ( 1 < $customer_orders->max_num_pages ) : ?>
		<div class="woocommerce-pagination">
			<?php if ( 1 !== $current_page ) : ?>
				<a class="btn-text" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ); ?>">→ سفارش‌های جدیدتر</a>
			<?php endif; ?>
			<?php if ( intval( $customer_orders->max_num_pages ) !== $current_page ) : ?>
				<a class="btn-text" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ); ?>">سفارش‌های قدیمی‌تر ←</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	</section>
	<?php
	echo $lmz_modals; // phpcs:ignore
else :
	?>
	<section class="acc-card"><p class="muted">هنوز سفارشی ثبت نکرده‌اید.</p><a class="btn" href="<?php echo esc_url( lmz_shop_url() ); ?>">رفتن به فروشگاه</a></section>
	<?php
endif;

do_action( 'woocommerce_after_account_orders', $has_orders );
