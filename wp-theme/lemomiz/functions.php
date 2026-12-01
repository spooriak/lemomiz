<?php
/**
 * Lemomiz theme bootstrap.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

define( 'LMZ_VER', '1.0.0' );
define( 'LMZ_DIR', get_template_directory() );
define( 'LMZ_URI', get_template_directory_uri() );

require LMZ_DIR . '/inc/options.php';
require LMZ_DIR . '/inc/helpers.php';
require LMZ_DIR . '/inc/customizer.php';
require LMZ_DIR . '/inc/template-tags.php';
require LMZ_DIR . '/inc/forms.php';
if ( class_exists( 'WooCommerce' ) ) {
	require LMZ_DIR . '/inc/woocommerce.php';
	require LMZ_DIR . '/inc/families.php';
}

add_action( 'after_setup_theme', 'lmz_setup' );

/**
 * Theme supports, menus and image sizes.
 */
function lmz_setup() {
	load_theme_textdomain( 'lemomiz', LMZ_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'custom-logo', array( 'height' => 46, 'width' => 232, 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 680,
			'single_image_width'    => 1200,
			'gallery_thumbnail_image_width' => 200,
			'product_grid'          => array( 'default_columns' => 3, 'default_rows' => 4 ),
		)
	);
	register_nav_menus(
		array(
			'primary'      => 'منوی اصلی (هدر)',
			'mobile'       => 'منوی موبایل',
			'footer-shop'  => 'فوتر: ستون ۱',
			'footer-help'  => 'فوتر: ستون ۲',
			'footer-about' => 'فوتر: ستون ۳',
		)
	);
}

add_action( 'wp_enqueue_scripts', 'lmz_assets', 20 );

/**
 * Styles and scripts.
 */
function lmz_assets() {
	wp_enqueue_style( 'lmz-base', LMZ_URI . '/assets/css/base.css', array(), LMZ_VER );
	wp_enqueue_style( 'lmz-theme', LMZ_URI . '/assets/css/theme.css', array( 'lmz-base' ), LMZ_VER );
	wp_enqueue_style( 'lmz-wp', LMZ_URI . '/assets/css/wp.css', array( 'lmz-theme' ), LMZ_VER );
	wp_add_inline_style( 'lmz-wp', lmz_custom_css() );

	$deps = array();
	if ( class_exists( 'WooCommerce' ) ) {
		$deps = array( 'jquery', 'wc-add-to-cart', 'wc-cart-fragments' );
		wp_enqueue_script( 'wc-add-to-cart' );
		wp_enqueue_script( 'wc-cart-fragments' );
	}
	wp_enqueue_script( 'lmz', LMZ_URI . '/assets/js/lemomiz.js', $deps, LMZ_VER, true );
	wp_localize_script( 'lmz', 'LMZ_CONFIG', lmz_js_config() );
	if ( function_exists( 'is_product' ) && is_product() ) {
		wp_enqueue_script( 'lmz-pdp', LMZ_URI . '/assets/js/pdp.js', array( 'lmz' ), LMZ_VER, true );
	}
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}

/**
 * Settings the front-end script needs.
 *
 * @return array
 */
function lmz_js_config() {
	$tiers = function_exists( 'lmz_tier_map' ) ? lmz_tier_map() : array();
	return array(
		'wp'           => 1,
		'ajax'         => admin_url( 'admin-ajax.php' ),
		'wcAjax'       => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
		'store'        => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
		'nonce'        => wp_create_nonce( 'lmz' ),
		'shop'         => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ),
		'cart'         => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
		'irr'          => function_exists( 'get_woocommerce_currency' ) && 'IRR' === get_woocommerce_currency() ? 1 : 0,
		'tiers'        => $tiers,
		'tierCats'     => lmz_list( 'tiers_cats' ),
		'qtyCards'     => array_map( 'intval', array_filter( array_map( 'trim', explode( ',', (string) lmz( 'tiers_cards' ) ) ) ) ),
		'saleLine'     => lmz( 'fest_on' ) && lmz( 'pdp_sale_line' ) ? lmz( 'fest_name' ) . ' · ' . lmz( 'fest_ends_text' ) : '',
		'instParts'    => max( 1, (int) lmz( 'pdp_inst_parts' ) ),
		'offerWait'    => lmz( 'pdp_offer_on' ) ? (int) lmz( 'pdp_offer_wait' ) : 0,
		'validate'     => (int) lmz( 'val_on' ),
		'msg'          => array(
			'required' => lmz( 'val_required' ),
			'select'   => lmz( 'val_select' ),
			'check'    => lmz( 'val_check' ),
			'email'    => lmz( 'val_email' ),
			'short'    => lmz( 'val_short' ),
			'pattern'  => lmz( 'val_pattern' ),
			'phone'    => lmz( 'val_phone' ),
			'other'    => lmz( 'val_other' ),
			'toast1'   => lmz( 'val_toast1' ),
			'toastn'   => lmz( 'val_toastn' ),
		),
	);
}

add_action( 'wp_head', 'lmz_head', 2 );

/**
 * Font preload, favicon fallback and theme colour.
 */
function lmz_head() {
	echo '<link rel="preload" href="' . esc_url( LMZ_URI . '/assets/fonts/IRANYekanX-Regular.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<meta name="theme-color" content="' . esc_attr( lmz( 'color_bg' ) ) . '">' . "\n";
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="' . esc_url( LMZ_URI . '/assets/img/favicon.png' ) . '">' . "\n";
	}
}

add_filter( 'body_class', 'lmz_body_class' );

/**
 * Body classes the stylesheets rely on.
 *
 * @param array $c Classes.
 * @return array
 */
function lmz_body_class( $c ) {
	$c[] = 'lmz';
	if ( function_exists( 'is_product' ) && is_product() ) {
		$c[] = 'pdp';
	}
	if ( is_page_template( 'page-templates/template-festival.php' ) ) {
		$c[] = 'yalda';
	}
	return $c;
}

add_filter( 'language_attributes', 'lmz_auth_attr' );

/**
 * html[data-auth] drives the guest / customer blocks in the stylesheet.
 *
 * @param string $out Attributes.
 * @return string
 */
function lmz_auth_attr( $out ) {
	return $out . ' data-auth="' . ( is_user_logged_in() ? 'in' : 'out' ) . '"';
}

add_filter( 'the_content', 'lmz_content_filter', 20 );

/**
 * Long dashes out of post content, ids on h2/h3 for the table of contents.
 *
 * @param string $html Content.
 * @return string
 */
function lmz_content_filter( $html ) {
	$html = lmz_dedash( $html );
	if ( is_singular() && in_the_loop() ) {
		$n    = 0;
		$html = preg_replace_callback(
			'/<(h2|h3)([^>]*)>(.*?)<\/\1>/su',
			function ( $m ) use ( &$n ) {
				$n++;
				if ( preg_match( '/\bid="/', $m[2] ) ) {
					return $m[0];
				}
				return '<' . $m[1] . $m[2] . ' id="s' . $n . '">' . $m[3] . '</' . $m[1] . '>';
			},
			$html
		);
	}
	return $html;
}

add_filter( 'excerpt_more', function () { return '…'; } );

add_action( 'widgets_init', 'lmz_widgets' );

/**
 * Optional sidebar for the blog.
 */
function lmz_widgets() {
	register_sidebar(
		array(
			'name'          => 'ستون کناری مجله',
			'id'            => 'blog',
			'before_widget' => '<section class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h3>',
			'after_title'   => '</h3>',
		)
	);
}

add_filter( 'document_title_separator', function () { return '|'; } );
