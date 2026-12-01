<?php
/**
 * Lemomiz Child: your changes live here so updating the parent theme loses nothing.
 *
 * - CSS: style.css in this folder (loaded after the parent styles).
 * - Templates: copy a file from the parent (e.g. woocommerce/single-product.php,
 *   front-page.php, page-templates/template-festival.php) into the same path here and edit it.
 * - Settings: add Customizer fields with the lmz_settings filter (example below);
 *   read any setting with lmz( 'key' ).
 *
 * @package Lemomiz_Child
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'lmz_child_assets', 30 );

/**
 * Child stylesheet after the parent ones.
 */
function lmz_child_assets() {
	wp_enqueue_style( 'lmz-child', get_stylesheet_uri(), array( 'lmz-wp' ), wp_get_theme()->get( 'Version' ) );
}

add_action( 'after_switch_theme', 'lmz_child_import_parent_settings' );

/**
 * First activation of the child theme: copy the Customizer settings already saved
 * for the parent theme, so nothing has to be entered again.
 */
function lmz_child_import_parent_settings() {
	if ( get_option( 'lmz_child_imported' ) ) {
		return;
	}
	$parent = get_option( 'theme_mods_' . get_template() );
	if ( is_array( $parent ) ) {
		$child = get_theme_mods();
		$child = is_array( $child ) ? $child : array();
		foreach ( $parent as $key => $value ) {
			if ( ! array_key_exists( $key, $child ) ) {
				set_theme_mod( $key, $value );
			}
		}
	}
	update_option( 'lmz_child_imported', 1 );
}

/*
 * Example: an extra Customizer field in the "Product page" section.
 *
 * add_filter( 'lmz_settings', function ( $s ) {
 *     $s['product']['fields']['pdp_extra_note'] = array( 'text', 'یادداشت زیر دکمه خرید', '' );
 *     return $s;
 * } );
 *
 * Then show it, for example after the price:
 * add_action( 'woocommerce_after_single_product', function () {
 *     if ( lmz( 'pdp_extra_note' ) ) {
 *         echo '<p class="container">' . esc_html( lmz( 'pdp_extra_note' ) ) . '</p>';
 *     }
 * } );
 */
