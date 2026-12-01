<?php
/**
 * Site header: announcement bar, sticky header with mega menu, panels.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;
$lmz_user = wp_get_current_user();
$lmz_name = $lmz_user && $lmz_user->exists() ? ( $lmz_user->display_name ? $lmz_user->display_name : $lmz_user->user_login ) : '';
$lmz_cnt  = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="sr-only" href="#main">رفتن به محتوا</a>
<?php if ( lmz( 'ann_on' ) ) : ?>
<div class="announce" role="region" aria-label="اطلاعیه"><div class="container">
	<span><?php echo esc_html( lmz( 'ann_text' ) ); ?> <a href="<?php echo esc_url( lmz( 'ann_link' ) ? lmz( 'ann_link' ) : lmz_fest_url() ); ?>"><?php echo esc_html( lmz( 'ann_link_text' ) ); ?></a></span>
	<?php if ( lmz( 'ann_countdown' ) && lmz_fest_end() ) : ?>
	<span class="sep" aria-hidden="true"></span><span class="countdown" data-countdown="<?php echo esc_attr( lmz_fest_end() ); ?>">پایان جشنواره …</span>
	<?php endif; ?>
</div></div>
<?php endif; ?>
<header class="hdr site-header<?php echo lmz( 'hdr_sticky' ) ? '' : ' no-stick'; ?>">
	<div class="container">
		<button class="icon-btn menu-toggle" data-open="menu" aria-label="منو"><?php echo lmz_icon( 'menu' ); // phpcs:ignore ?></button>
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>، صفحه اصلی">
			<?php
			$lmz_logo = get_theme_mod( 'custom_logo' );
			if ( $lmz_logo ) {
				echo wp_get_attachment_image( $lmz_logo, 'full', false, array( 'alt' => get_bloginfo( 'name' ) ) );
			} else {
				echo '<img src="' . esc_url( LMZ_URI . '/assets/img/logo.svg' ) . '" alt="lemomiz" width="116" height="23">';
			}
			?>
		</a>
		<nav class="hdr-nav" aria-label="منوی اصلی"><?php lmz_primary_nav(); ?></nav>
		<ul class="hdr-icons">
			<li><button data-open="search" aria-label="جستجو"><?php echo lmz_icon( 'search' ); // phpcs:ignore ?></button></li>
			<li class="account-menu"><a class="acc-link" href="<?php echo esc_url( lmz_account_url() ); ?>" aria-label="حساب کاربری"><?php echo lmz_icon( 'user' ); // phpcs:ignore ?><span class="auth-dot" data-auth-only="in"></span></a>
				<?php if ( is_user_logged_in() ) : ?>
				<div class="account-dropdown"><div class="hello">سلام، <b><?php echo esc_html( $lmz_name ); ?></b></div><ul><?php echo lmz_account_links(); // phpcs:ignore ?></ul></div>
				<?php endif; ?>
			</li>
			<li><button data-open="cart" aria-label="سبد خرید"><?php echo lmz_icon( 'bag' ); // phpcs:ignore ?><span class="cart-count" data-count="<?php echo (int) $lmz_cnt; ?>"><?php echo esc_html( lmz_fa( $lmz_cnt ) ); ?></span></button></li>
		</ul>
	</div>
</header>

<div class="mobile-menu" data-panel="menu" aria-hidden="true"><div class="scrim" data-close></div><div class="panel">
	<div class="panel-head"><img src="<?php echo esc_url( LMZ_URI . '/assets/img/logo.svg' ); ?>" alt="lemomiz" width="100" height="20"><button class="icon-btn" data-close aria-label="بستن"><?php echo lmz_icon( 'close' ); // phpcs:ignore ?></button></div>
	<?php lmz_mobile_nav(); ?>
	<ul>
		<?php if ( is_user_logged_in() ) : ?>
		<li><a href="<?php echo esc_url( lmz_account_url() ); ?>">حساب کاربری من</a></li>
		<li><a href="<?php echo esc_url( function_exists( 'wc_logout_url' ) ? wc_logout_url() : wp_logout_url() ); ?>">خروج</a></li>
		<?php else : ?>
		<li><a href="<?php echo esc_url( lmz_account_url() ); ?>">ورود / عضویت</a></li>
		<?php endif; ?>
	</ul>
	<div style="margin-top:24px"><?php echo lmz_social_links(); // phpcs:ignore ?></div>
</div></div>

<div class="search-drop" data-panel="search" role="dialog" aria-label="جستجو"><div class="scrim" data-close></div><div class="sd-panel"><div class="container inner"><button class="icon-btn close" data-close aria-label="بستن"><?php echo lmz_icon( 'close' ); // phpcs:ignore ?></button>
	<form data-search-form role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get"><label class="sr-only" for="search-input">جستجوی محصولات</label><input id="search-input" name="s" type="search" placeholder="جستجوی محصولات…" autocomplete="off"><input type="hidden" name="post_type" value="product"><button class="icon-btn" aria-label="جستجو"><?php echo lmz_icon( 'search' ); // phpcs:ignore ?></button></form>
	<p class="search-hint" id="search-hint">نام محصول را بنویسید، مثلا «دسک پد» یا «نوت پد»</p>
	<div class="search-results" id="search-results"></div>
</div></div></div>

<div class="cart-panel" data-panel="cart" role="dialog" aria-label="سبد خرید"><div class="scrim" data-close></div><div class="panel">
	<header><h3>سبد خرید</h3><button class="icon-btn" data-close aria-label="بستن"><?php echo lmz_icon( 'close' ); // phpcs:ignore ?></button></header>
	<div class="items widget_shopping_cart_content"><?php if ( function_exists( 'woocommerce_mini_cart' ) ) { woocommerce_mini_cart(); } ?></div>
</div></div>

<main id="main">
