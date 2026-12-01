<?php
/**
 * Built-in forms (newsletter, contact, corporate gift request): sent to the site's email.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_lmz_form', 'lmz_handle_form' );
add_action( 'admin_post_nopriv_lmz_form', 'lmz_handle_form' );

/**
 * Email the submitted fields, then go back to the page with a thank-you flag.
 */
function lmz_handle_form() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	if ( ! isset( $_POST['lmz_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lmz_nonce'] ) ), 'lmz_form' ) ) {
		wp_safe_redirect( add_query_arg( 'lmz_sent', 'error', $back ) );
		exit;
	}
	if ( ! empty( $_POST['lmz_hp'] ) ) { // Honeypot.
		wp_safe_redirect( $back );
		exit;
	}
	$kind   = isset( $_POST['lmz_kind'] ) ? sanitize_key( wp_unslash( $_POST['lmz_kind'] ) ) : 'contact';
	$labels = array(
		'contact'  => 'ایمیل یا موبایل',
		'name'     => 'نام',
		'company'  => 'شرکت',
		'mobile'   => 'موبایل',
		'qty'      => 'تعداد تقریبی',
		'subject'  => 'موضوع',
		'message'  => 'پیام',
	);
	$body = '';
	foreach ( $labels as $k => $label ) {
		if ( ! empty( $_POST[ $k ] ) ) {
			$body .= $label . ': ' . sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ) . "\n";
		}
	}
	$titles = array(
		'newsletter' => 'عضویت تازه در خبرنامه',
		'gifts'      => 'درخواست خرید سازمانی',
		'contact'    => 'پیام تازه از فرم تماس',
	);
	$to = ( 'gifts' === $kind && is_email( lmz( 'gifts_email' ) ) ) ? lmz( 'gifts_email' ) : get_option( 'admin_email' );
	if ( $body ) {
		wp_mail( $to, '[' . get_bloginfo( 'name' ) . '] ' . ( isset( $titles[ $kind ] ) ? $titles[ $kind ] : $titles['contact'] ), $body . "\n" . $back );
	}
	wp_safe_redirect( add_query_arg( 'lmz_sent', $kind, $back ) . ( 'newsletter' === $kind ? '' : '#sent' ) );
	exit;
}

/**
 * Hidden fields for a built-in form.
 *
 * @param string $kind newsletter | contact | gifts.
 * @return string
 */
function lmz_form_fields( $kind ) {
	return '<input type="hidden" name="action" value="lmz_form"><input type="hidden" name="lmz_kind" value="' . esc_attr( $kind ) . '">'
		. '<input type="text" name="lmz_hp" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">'
		. wp_nonce_field( 'lmz_form', 'lmz_nonce', true, false );
}
