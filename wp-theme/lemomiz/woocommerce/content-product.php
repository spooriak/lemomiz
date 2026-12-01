<?php
/**
 * Product card in any WooCommerce loop (shortcodes, related products, archives).
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

global $product;
if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}
echo lmz_card( $product, (int) wc_get_loop_prop( 'loop' ) ); // phpcs:ignore
