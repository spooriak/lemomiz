<?php
/**
 * Shop and product category pages.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();

$lmz_term  = is_product_category() ? get_queried_object() : null;
$lmz_plain = is_shop() && ! is_search() && ! is_paged() && empty( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification

/* banner: category thumbnail, else the shop page image */
$lmz_banner = '';
if ( $lmz_term ) {
	$lmz_tid = (int) get_term_meta( $lmz_term->term_id, 'lmz_banner_id', true );
	if ( $lmz_tid ) {
		$lmz_banner = wp_get_attachment_image( $lmz_tid, 'full', false, array( 'alt' => $lmz_term->name ) );
	}
} elseif ( is_shop() && has_post_thumbnail( wc_get_page_id( 'shop' ) ) ) {
	$lmz_banner = get_the_post_thumbnail( wc_get_page_id( 'shop' ), 'full' );
}

/* chips: siblings in a category family, otherwise the top level categories */
$lmz_root = 0;
if ( $lmz_term ) {
	$lmz_kids = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $lmz_term->term_id, 'hide_empty' => true ) );
	if ( $lmz_term->parent || $lmz_kids ) {
		$lmz_root = $lmz_term->parent ? $lmz_term->parent : $lmz_term->term_id;
	}
}
if ( $lmz_root ) {
	$lmz_group = array_merge( array( get_term( $lmz_root, 'product_cat' ) ), get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $lmz_root, 'hide_empty' => true ) ) );
} else {
	$lmz_group = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
}
$lmz_chips = '<ul class="chips"><li><a href="' . esc_url( lmz_shop_url() ) . '"' . ( $lmz_term ? '' : ' class="active"' ) . '>همه محصولات</a></li>';
foreach ( $lmz_group as $c ) {
	$on         = $lmz_term && $c->term_id === $lmz_term->term_id;
	$lmz_chips .= '<li><a class="' . ( $on ? 'active' : '' ) . '" href="' . esc_url( get_term_link( $c ) ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>' . esc_html( ( $lmz_root && $c->term_id === $lmz_root ? 'همه ' : '' ) . $c->name ) . '</a></li>';
}
$lmz_chips .= '</ul>';

$lmz_title = $lmz_term ? $lmz_term->name : ( is_search() ? 'نتایج جستجو: ' . get_search_query() : woocommerce_page_title( false ) );
$lmz_intro = $lmz_term ? term_description( $lmz_term ) : ( is_shop() ? get_post_field( 'post_excerpt', wc_get_page_id( 'shop' ) ) : '' );
?>
<?php if ( $lmz_banner ) : ?><div class="banner"><?php echo $lmz_banner; // phpcs:ignore ?></div><?php endif; ?>
<div class="container">
	<?php
	lmz_wc_crumbs();
	if ( $lmz_term && $lmz_term->parent ) {
		$lmz_par = get_term( $lmz_term->parent, 'product_cat' );
		echo '<a class="back-link" href="' . esc_url( get_term_link( $lmz_par ) ) . '">' . lmz_icon( 'arrow-r' ) . ' بازگشت به ' . esc_html( $lmz_par->name ) . '</a>'; // phpcs:ignore
	}
	?>
	<header class="phead"><h1><?php echo esc_html( $lmz_title ); ?></h1><?php if ( $lmz_intro ) : ?><div class="phead-intro"><?php echo wp_kses_post( wpautop( $lmz_intro ) ); ?></div><?php endif; ?></header>
	<?php
	echo $lmz_chips; // phpcs:ignore
	woocommerce_output_all_notices();

	if ( $lmz_plain ) {
		/* shop front: one section per top category */
		$lmz_shown = array();
		foreach ( $lmz_group as $c ) {
			$ids = wc_get_products( array( 'category' => array( $c->slug ), 'status' => 'publish', 'limit' => 12, 'return' => 'ids', 'visibility' => 'catalog' ) );
			$ids = array_diff( $ids, $lmz_shown );
			if ( ! $ids ) {
				continue;
			}
			$lmz_shown = array_merge( $lmz_shown, $ids );
			$items     = array_filter( array_map( 'wc_get_product', $ids ) );
			echo '<section><div class="subhead"><h2>' . esc_html( $c->name ) . '</h2><a href="' . esc_url( get_term_link( $c ) ) . '">مشاهده همه ' . esc_html( $c->name ) . ' ←</a></div>' . lmz_grid( $items, 0 === count( $items ) % 3 ? 3 : 4 ) . '</section>'; // phpcs:ignore
		}
	} elseif ( woocommerce_product_loop() ) {
		global $wp_query;
		echo '<div class="toolbar2"><span id="shop-count">نمایش ' . esc_html( lmz_fa( $wp_query->found_posts ) ) . ' محصول</span><div class="flex">';
		woocommerce_catalog_ordering();
		echo '</div></div>';
		echo '<ul class="pc-grid cols-3" id="shop-products">';
		$i = 0;
		while ( have_posts() ) {
			the_post();
			$prod = wc_get_product( get_the_ID() );
			if ( $prod && $prod->is_visible() ) {
				echo lmz_card( $prod, $i++ ); // phpcs:ignore
			}
		}
		echo '</ul>';
		woocommerce_pagination();
	} else {
		echo '<div class="empty-state">محصولی در این دسته پیدا نشد.</div>';
	}
	?>
</div>
<div style="height:56px"></div>
<?php
echo lmz_quotes_block(); // phpcs:ignore
get_footer();
