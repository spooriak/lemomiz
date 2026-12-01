<?php
/**
 * Default page (also cart, checkout, my account and legal pages).
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();
$lmz_wc_page = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
while ( have_posts() ) :
	the_post();
	$lmz_content = apply_filters( 'the_content', get_the_content() );
	preg_match_all( '/<h2[^>]*id="([^"]+)"[^>]*>(.*?)<\/h2>/su', $lmz_content, $lmz_toc, PREG_SET_ORDER );
	?>
	<div class="container">
		<?php
		if ( ! $lmz_wc_page ) {
			echo lmz_crumbs( array( array( 'خانه', home_url( '/' ) ), array( get_the_title(), '' ) ) ); // phpcs:ignore
		}
		echo lmz_simple_head( get_the_title(), has_excerpt() ? get_the_excerpt() : '' ); // phpcs:ignore
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) && ! is_wc_endpoint_url( 'order-received' ) ) {
			$lmz_step = is_cart() ? 0 : 1;
			echo '<ol class="steps">';
			foreach ( array( 'سبد خرید', 'جزئیات پرداخت', 'تکمیل سفارش' ) as $i => $t ) {
				echo '<li class="' . ( $i <= $lmz_step ? 'on' : '' ) . '"><b>' . esc_html( lmz_fa( $i + 1 ) ) . '</b>' . esc_html( $t ) . '</li>';
			}
			echo '</ol>';
		}
		?>
	</div>
	<?php if ( $lmz_wc_page ) : ?>
	<div class="container wc-page"><?php echo $lmz_content; // phpcs:ignore ?></div>
	<?php elseif ( count( $lmz_toc ) > 1 ) : ?>
	<div class="legal"><aside class="toc" aria-label="در این صفحه"><b>در این صفحه</b><ol>
		<?php
		foreach ( $lmz_toc as $t ) {
			echo '<li><a href="#' . esc_attr( $t[1] ) . '">' . esc_html( wp_strip_all_tags( $t[2] ) ) . '</a></li>';
		}
		?>
	</ol></aside><article class="entry"><?php echo $lmz_content; // phpcs:ignore ?></article></div>
	<?php else : ?>
	<div class="container-narrow entry"><?php echo $lmz_content; // phpcs:ignore ?></div>
	<?php endif; ?>
	<div style="height:72px"></div>
	<?php
endwhile;
get_footer();
