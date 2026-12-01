<?php
/**
 * Header navigation, mega menu, gifts submenu, panels and footer columns.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

/**
 * Products mega menu: categories, featured products, promo tile, footer links.
 *
 * @return string
 */
function lmz_mega_menu() {
	$cats = '';
	foreach ( lmz_list( 'mega_cats' ) as $slug ) {
		$t = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $t ) {
			continue;
		}
		$thumb = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
		$img   = $thumb ? wp_get_attachment_image( $thumb, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : '';
		$cats .= '<a class="mm-cat" href="' . esc_url( get_term_link( $t ) ) . '"><span class="ph">' . $img . '</span><span><b>' . esc_html( $t->name ) . '</b><small>' . lmz_fa( $t->count ) . ' محصول</small></span></a>';
	}
	$feat = '';
	foreach ( function_exists( 'wc_get_product' ) ? lmz_products( lmz_list( 'mega_products' ) ) : array() as $p ) {
		$feat .= '<a class="mm-prod" href="' . esc_url( $p->get_permalink() ) . '"><span class="ph">' . lmz_img( $p->get_image_id(), '180px' ) . '</span><b>' . esc_html( $p->get_name() ) . '</b><span class="p">' . lmz_card_price( $p ) . '</span></a>';
	}
	$promo = '';
	if ( lmz( 'mega_promo_on' ) ) {
		$img   = lmz( 'mega_promo_img' ) ? lmz( 'mega_promo_img' ) : lmz( 'fest_banner' );
		$link  = lmz( 'mega_promo_link' ) ? lmz( 'mega_promo_link' ) : lmz_fest_url();
		$promo = '<a class="mm-promo" href="' . esc_url( $link ) . '"><img src="' . esc_url( $img ) . '" alt="' . esc_attr( lmz( 'fest_name' ) ) . '" loading="lazy"><span class="t"><b>🎁 ' . esc_html( lmz( 'fest_name' ) ) . '</b>' . esc_html( lmz( 'fest_promo_text' ) ) . '</span></a>';
	}
	$foot = '';
	foreach ( lmz_rows( 'mega_foot', 2 ) as $r ) {
		$foot .= '<a href="' . esc_url( lmz_link( $r[1] ) ) . '">' . esc_html( $r[0] ) . '</a>';
	}
	return '<div class="mega"><div class="mega-inner2">'
		. '<div class="mm-col"><h4>' . esc_html( lmz( 'mega_cats_title' ) ) . '</h4><div class="mm-cats">' . $cats . '</div></div>'
		. '<div class="mm-col"><h4>' . esc_html( lmz( 'mega_prod_title' ) ) . '</h4><div class="mm-prods">' . $feat . '</div></div>'
		. $promo . '</div>' . ( $foot ? '<div class="mm-foot"><div class="container">' . $foot . '</div></div>' : '' ) . '</div>';
}

/**
 * Corporate gifts dropdown (three programmes + "all").
 *
 * @return string
 */
function lmz_gifts_drop() {
	if ( ! lmz( 'gifts_menu_on' ) ) {
		return '';
	}
	$base  = lmz_gifts_url();
	$out   = '<ul class="drop">';
	foreach ( lmz_gift_programmes() as $g ) {
		$out .= '<li><a href="' . esc_url( $base . '#' . $g['anchor'] ) . '"><b>' . esc_html( $g['title'] ) . '</b><small>' . esc_html( $g['sub'] ) . '</small></a></li>';
	}
	return $out . '<li class="all"><a href="' . esc_url( $base ) . '">همه ' . esc_html( lmz( 'gifts_label' ) ) . ' ←</a></li></ul>';
}

/**
 * The three corporate gift programmes.
 *
 * @return array
 */
function lmz_gift_programmes() {
	$anchors = array( 1 => 'welcome-kit', 2 => 'occasions', 3 => 'client-gifts' );
	$out     = array();
	foreach ( $anchors as $i => $a ) {
		if ( lmz( 'gift' . $i . '_title' ) ) {
			$out[] = array(
				'anchor'   => $a,
				'title'    => lmz( 'gift' . $i . '_title' ),
				'sub'      => lmz( 'gift' . $i . '_sub' ),
				'text'     => lmz( 'gift' . $i . '_text' ),
				'products' => lmz_list( 'gift' . $i . '_products' ),
			);
		}
	}
	return $out;
}

/**
 * Walker for the primary menu: children become a .drop list (menu item description as subtitle),
 * items with the CSS class lmz-mega get the products mega menu.
 */
class LMZ_Nav_Walker extends Walker_Nav_Menu {

	/**
	 * Start a submenu.
	 *
	 * @param string   $output Output.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Args.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="drop">';
	}

	/**
	 * End a submenu.
	 *
	 * @param string   $output Output.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Args.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
	}

	/**
	 * Start an item.
	 *
	 * @param string   $output Output.
	 * @param WP_Post  $item   Item.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Args.
	 * @param int      $id     ID.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes = (array) $item->classes;
		$mega    = in_array( 'lmz-mega', $classes, true );
		$cls     = array();
		if ( $mega ) {
			$cls[] = 'has-mega';
		} elseif ( in_array( 'menu-item-has-children', $classes, true ) ) {
			$cls[] = 'has-drop';
		}
		if ( array_intersect( array( 'current-menu-item', 'current-menu-ancestor', 'current_page_item' ), $classes ) ) {
			$cls[] = 'current';
		}
		$output .= '<li class="' . esc_attr( implode( ' ', $cls ) ) . '">';
		$attrs   = ' href="' . esc_url( $item->url ) . '"';
		if ( $item->target ) {
			$attrs .= ' target="' . esc_attr( $item->target ) . '"';
		}
		if ( in_array( 'lmz-promo', $classes, true ) ) {
			$attrs .= ' class="promo-link"';
		}
		if ( $depth > 0 ) {
			$output .= '<a' . $attrs . '><b>' . esc_html( $item->title ) . '</b>' . ( $item->description ? '<small>' . esc_html( $item->description ) . '</small>' : '' ) . '</a>';
		} else {
			$output .= '<a' . $attrs . ( $mega || in_array( 'menu-item-has-children', $classes, true ) ? ' aria-haspopup="true"' : '' ) . '>' . esc_html( $item->title ) . '</a>';
			if ( $mega ) {
				$output .= lmz_mega_menu();
			}
		}
	}

	/**
	 * End an item.
	 *
	 * @param string   $output Output.
	 * @param WP_Post  $item   Item.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Args.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= '</li>';
	}
}

/**
 * Primary navigation (assigned menu, else the fallback list from the header settings).
 */
function lmz_primary_nav() {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'items_wrap'     => '<ul>%3$s</ul>',
				'walker'         => new LMZ_Nav_Walker(),
				'depth'          => 2,
			)
		);
		return;
	}
	$items = '';
	foreach ( lmz_rows( 'nav_fallback', 2 ) as $r ) {
		list( $label, $target ) = $r;
		if ( 'mega' === $target ) {
			$items .= '<li class="has-mega' . ( function_exists( 'is_shop' ) && is_shop() ? ' current' : '' ) . '"><a href="' . esc_url( lmz_shop_url() ) . '" aria-haspopup="true">' . esc_html( $label ) . '</a>' . lmz_mega_menu() . '</li>';
		} elseif ( 'gifts' === $target ) {
			$drop   = lmz_gifts_drop();
			$items .= '<li class="' . ( $drop ? 'has-drop' : '' ) . '"><a href="' . esc_url( lmz_gifts_url() ) . '"' . ( $drop ? ' aria-haspopup="true"' : '' ) . '>' . esc_html( $label ) . '</a>' . $drop . '</li>';
		} else {
			$items .= '<li><a href="' . esc_url( lmz_link( $target ) ) . '">' . esc_html( $label ) . '</a></li>';
		}
	}
	if ( lmz( 'fest_on' ) ) {
		$items .= '<li class="' . ( is_page_template( 'page-templates/template-festival.php' ) ? 'current' : '' ) . '"><a class="promo-link" href="' . esc_url( lmz_fest_url() ) . '">' . esc_html( lmz( 'fest_menu_label' ) ) . '</a></li>';
	}
	echo '<ul>' . $items . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Mobile menu list.
 */
function lmz_mobile_nav() {
	if ( has_nav_menu( 'mobile' ) || has_nav_menu( 'primary' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => has_nav_menu( 'mobile' ) ? 'mobile' : 'primary',
				'container'      => false,
				'items_wrap'     => '<ul>%3$s</ul>',
				'depth'          => 2,
			)
		);
		return;
	}
	$out = '<ul>';
	foreach ( lmz_rows( 'nav_fallback', 2 ) as $r ) {
		if ( 'mega' === $r[1] ) {
			$sub = '';
			foreach ( lmz_list( 'mega_cats' ) as $slug ) {
				$t = get_term_by( 'slug', $slug, 'product_cat' );
				if ( $t ) {
					$sub .= '<li><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></li>';
				}
			}
			$out .= '<li><a href="' . esc_url( lmz_shop_url() ) . '">' . esc_html( $r[0] ) . '</a><ul class="sub-menu">' . $sub . '</ul></li>';
		} elseif ( 'gifts' === $r[1] ) {
			$sub = '';
			foreach ( lmz_gift_programmes() as $g ) {
				$sub .= '<li><a href="' . esc_url( lmz_gifts_url() . '#' . $g['anchor'] ) . '">' . esc_html( $g['title'] ) . '</a></li>';
			}
			$out .= '<li><a href="' . esc_url( lmz_gifts_url() ) . '">' . esc_html( $r[0] ) . '</a>' . ( $sub ? '<ul class="sub-menu">' . $sub . '</ul>' : '' ) . '</li>';
		} else {
			$out .= '<li><a href="' . esc_url( lmz_link( $r[1] ) ) . '">' . esc_html( $r[0] ) . '</a></li>';
		}
	}
	if ( lmz( 'fest_on' ) ) {
		$out .= '<li><a href="' . esc_url( lmz_fest_url() ) . '">' . esc_html( lmz( 'fest_menu_label' ) ) . '</a></li>';
	}
	echo $out . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Account links for the header dropdown.
 *
 * @return string
 */
function lmz_account_links() {
	if ( ! function_exists( 'wc_get_account_menu_items' ) ) {
		return '<li><a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">خروج</a></li>';
	}
	$out = '';
	foreach ( wc_get_account_menu_items() as $ep => $label ) {
		$out .= '<li><a href="' . esc_url( wc_get_account_endpoint_url( $ep ) ) . '">' . esc_html( $label ) . '</a></li>';
	}
	return $out;
}

/**
 * My account URL.
 *
 * @return string
 */
function lmz_account_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
}

/**
 * Footer link column from a menu location or the defaults.
 *
 * @param string $location Menu location.
 * @param string $title    Column title.
 * @param array  $fallback [ [ label, link ], ... ].
 * @return string
 */
function lmz_footer_col( $location, $title, $fallback ) {
	$out = '<nav class="ft-col" aria-label="' . esc_attr( $title ) . '"><h3>' . esc_html( $title ) . '</h3>';
	if ( has_nav_menu( $location ) ) {
		$out .= wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'depth'          => 1,
				'echo'           => false,
			)
		);
	} else {
		$out .= '<ul>';
		foreach ( $fallback as $l ) {
			$out .= '<li><a href="' . esc_url( lmz_link( $l[1] ) ) . '">' . esc_html( $l[0] ) . '</a></li>';
		}
		$out .= '</ul>';
	}
	return $out . '</nav>';
}

/**
 * Countdown target for the festival.
 *
 * @return string
 */
function lmz_fest_end() {
	return lmz( 'fest_on' ) ? (string) lmz( 'fest_end' ) : '';
}
