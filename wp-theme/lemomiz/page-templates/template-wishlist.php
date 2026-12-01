<?php
/**
 * Template Name: علاقه‌مندی‌ها
 * Wishlist saved in the browser; products are loaded from the WooCommerce Store API.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container"><?php echo lmz_simple_head( get_the_title(), 'ابزارهایی که برای میز خود برگزیده‌اید' ); // phpcs:ignore ?><div id="wishlist-page"><p class="muted center">در حال بارگذاری…</p></div></div><div style="height:72px"></div>
<?php
get_footer();
