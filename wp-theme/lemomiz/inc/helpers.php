<?php
/**
 * Formatting, icons, links and shared markup blocks.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

/* ---------------------------------------------------------------- numbers and money */

/**
 * Western digits to Persian digits.
 *
 * @param mixed $s Text.
 * @return string
 */
function lmz_fa( $s ) {
	return strtr( (string) $s, array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ) );
}

/**
 * Store amount to toman (stores priced in rial are divided by 10).
 *
 * @param float $n Amount in store currency.
 * @return float
 */
function lmz_toman( $n ) {
	return ( function_exists( 'get_woocommerce_currency' ) && 'IRR' === get_woocommerce_currency() ) ? $n / 10 : (float) $n;
}

/**
 * Toman to store currency.
 *
 * @param float $n Amount in toman.
 * @return float
 */
function lmz_store_amount( $n ) {
	return ( function_exists( 'get_woocommerce_currency' ) && 'IRR' === get_woocommerce_currency() ) ? $n * 10 : (float) $n;
}

/**
 * Number with dot thousands separators in Persian digits.
 *
 * @param float $n Amount in toman.
 * @return string
 */
function lmz_num( $n ) {
	return lmz_fa( number_format( round( (float) $n ), 0, '', '.' ) );
}

/**
 * Formatted price in toman, from a store amount.
 *
 * @param float $n Store amount.
 * @return string
 */
function lmz_money( $n ) {
	return lmz_num( lmz_toman( $n ) ) . ' تومان';
}

/**
 * Round to the nearest thousand (store amount aware).
 *
 * @param float $n Store amount.
 * @return float
 */
function lmz_thousand( $n ) {
	$step = lmz_store_amount( 1000 );
	return round( $n / $step ) * $step;
}

/**
 * Struck-through price: number only, the currency shows once on the sale price.
 *
 * @param float $n Store amount.
 * @return string
 */
function lmz_old_price( $n ) {
	return '<del aria-label="قیمت قبل">' . lmz_num( lmz_toman( $n ) ) . '</del>';
}

/**
 * Gregorian timestamp to Jalali date (Persian digits).
 *
 * @param int $ts Unix timestamp.
 * @return string
 */
function lmz_jdate( $ts ) {
	$gy  = (int) gmdate( 'Y', $ts );
	$gm  = (int) gmdate( 'n', $ts );
	$gd  = (int) gmdate( 'j', $ts );
	$gdm = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
	$gy2 = $gm > 2 ? $gy + 1 : $gy;
	$days = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $gdm[ $gm - 1 ];
	$jy   = -1595 + ( 33 * intdiv( $days, 12053 ) );
	$days %= 12053;
	$jy  += 4 * intdiv( $days, 1461 );
	$days %= 1461;
	if ( $days > 365 ) {
		$jy  += intdiv( $days - 1, 365 );
		$days = ( $days - 1 ) % 365;
	}
	if ( $days < 186 ) {
		$jm = 1 + intdiv( $days, 31 );
		$jd = 1 + ( $days % 31 );
	} else {
		$jm = 7 + intdiv( $days - 186, 30 );
		$jd = 1 + ( ( $days - 186 ) % 30 );
	}
	return lmz_fa( sprintf( '%d/%02d/%02d', $jy, $jm, $jd ) );
}

/* ---------------------------------------------------------------- links */

/**
 * Permalink of a page chosen in a setting, else of the page with this slug.
 *
 * @param string $setting Setting key holding a page ID ('' to skip).
 * @param string $slug    Fallback page slug.
 * @return string
 */
function lmz_page_url( $setting, $slug ) {
	$id = $setting ? absint( lmz( $setting ) ) : 0;
	if ( $id && get_post( $id ) ) {
		return get_permalink( $id );
	}
	$p = get_page_by_path( $slug );
	return $p ? get_permalink( $p ) : home_url( '/' . $slug . '/' );
}

/**
 * Festival page URL.
 *
 * @return string
 */
function lmz_fest_url() {
	return lmz_page_url( 'fest_page', 'yalda' );
}

/**
 * Corporate gifts page URL.
 *
 * @return string
 */
function lmz_gifts_url() {
	return lmz_page_url( 'gifts_page', 'bulk-purchase' );
}

/**
 * Product category URL by slug.
 *
 * @param string $slug Category slug.
 * @return string
 */
function lmz_cat_url( $slug ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	$u = $t ? get_term_link( $t ) : '';
	return ( $u && ! is_wp_error( $u ) ) ? $u : home_url( '/category/' . $slug . '/' );
}

/**
 * Shop page URL.
 *
 * @return string
 */
function lmz_shop_url() {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
}

/**
 * Resolve a link written in a setting: cat:slug, page:slug, /path, #anchor or a full URL.
 *
 * @param string $v Raw value.
 * @return string
 */
function lmz_link( $v ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return home_url( '/' );
	}
	if ( 0 === strpos( $v, 'cat:' ) ) {
		return lmz_cat_url( substr( $v, 4 ) );
	}
	if ( 0 === strpos( $v, 'page:' ) ) {
		return lmz_page_url( '', substr( $v, 5 ) );
	}
	if ( 'shop' === $v ) {
		return lmz_shop_url();
	}
	if ( 'blog' === $v ) {
		$pid = (int) get_option( 'page_for_posts' );
		return $pid ? get_permalink( $pid ) : home_url( '/blog/' );
	}
	if ( 'gifts' === $v ) {
		return lmz_gifts_url();
	}
	if ( 'festival' === $v ) {
		return lmz_fest_url();
	}
	if ( '/' === $v[0] ) {
		return home_url( $v );
	}
	return $v;
}

/* ---------------------------------------------------------------- products */

/**
 * Product by ID or slug (cached).
 *
 * @param string|int $token ID or slug.
 * @return WC_Product|null
 */
function lmz_product( $token ) {
	static $cache = array();
	$token = trim( (string) $token );
	if ( '' === $token || ! function_exists( 'wc_get_product' ) ) {
		return null;
	}
	if ( array_key_exists( $token, $cache ) ) {
		return $cache[ $token ];
	}
	$p = null;
	if ( ctype_digit( $token ) ) {
		$p = wc_get_product( (int) $token );
	} else {
		$post = get_page_by_path( $token, OBJECT, 'product' );
		$p    = $post ? wc_get_product( $post->ID ) : null;
	}
	if ( $p && 'publish' !== $p->get_status() ) {
		$p = null;
	}
	$cache[ $token ] = $p ? $p : null;
	return $cache[ $token ];
}

/**
 * Products from a list of IDs or slugs.
 *
 * @param array $tokens IDs or slugs.
 * @return WC_Product[]
 */
function lmz_products( $tokens ) {
	return array_values( array_filter( array_map( 'lmz_product', (array) $tokens ) ) );
}

/**
 * Current price, regular price and (for variable / grouped) the range.
 *
 * @param WC_Product $p Product.
 * @return array [ price, reg, min, max ]
 */
function lmz_pinfo( $p ) {
	if ( $p->is_type( 'variable' ) ) {
		$min = (float) $p->get_variation_price( 'min' );
		$max = (float) $p->get_variation_price( 'max' );
		$reg = (float) $p->get_variation_regular_price( 'min' );
		return array( $min, max( $reg, $min ), $min, $max );
	}
	if ( $p->is_type( 'grouped' ) ) {
		$prices = array();
		foreach ( $p->get_children() as $cid ) {
			$c = wc_get_product( $cid );
			if ( $c && '' !== $c->get_price() ) {
				$prices[] = (float) $c->get_price();
			}
		}
		$min = $prices ? min( $prices ) : 0;
		$max = $prices ? max( $prices ) : 0;
		return array( $min, $min, $min, $max );
	}
	$price = (float) $p->get_price();
	$reg   = (float) $p->get_regular_price();
	return array( $price, max( $reg, $price ), $price, $price );
}

/**
 * Discount percent of a product (0 when not on sale).
 *
 * @param WC_Product $p Product.
 * @return int
 */
function lmz_discount( $p ) {
	list( $price, $reg ) = lmz_pinfo( $p );
	return ( $reg > $price && $reg > 0 ) ? (int) round( ( $reg - $price ) / $reg * 100 ) : 0;
}

/**
 * Width x height in cm, read from the short description ("سایز 30 در 60") or the name.
 *
 * @param WC_Product $p Product.
 * @return array|null [ long, short ]
 */
function lmz_dims_wh( $p ) {
	$txt = wp_strip_all_tags( $p->get_short_description() );
	if ( ! preg_match( '/سایز\s*([۰-۹0-9]+)\s*در\s*([۰-۹0-9]+)/u', $txt, $m ) && ! preg_match( '/([۰-۹0-9]+)\s*[×x]\s*([۰-۹0-9]+)/u', $p->get_name(), $m ) ) {
		return null;
	}
	$en = array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' );
	$a  = (int) strtr( $m[1], $en );
	$b  = (int) strtr( $m[2], $en );
	return array( max( $a, $b ), min( $a, $b ) );
}

/**
 * Size text, e.g. "۳۰ × ۶۰ سانتی‌متر".
 *
 * @param WC_Product $p Product.
 * @return string
 */
function lmz_dims( $p ) {
	$wh = lmz_dims_wh( $p );
	return $wh ? lmz_fa( $wh[1] ) . ' × ' . lmz_fa( $wh[0] ) . ' سانتی‌متر' : '';
}

/**
 * Card subtitle: size, else the deepest category.
 *
 * @param WC_Product $p Product.
 * @return string
 */
function lmz_card_sub( $p ) {
	$d = lmz_dims( $p );
	if ( $d ) {
		return $d;
	}
	$terms = get_the_terms( $p->get_id(), 'product_cat' );
	return ( $terms && ! is_wp_error( $terms ) ) ? end( $terms )->name : '';
}

/**
 * Responsive product image.
 *
 * @param int    $att   Attachment ID.
 * @param string $sizes sizes attribute.
 * @param array  $attrs Extra attributes.
 * @param string $size  Registered size.
 * @return string
 */
function lmz_img( $att, $sizes = '(max-width:600px) 48vw, (max-width:1100px) 32vw, 25vw', $attrs = array(), $size = 'woocommerce_thumbnail' ) {
	$attrs = array_merge( array( 'loading' => 'lazy', 'sizes' => $sizes, 'alt' => '' ), $attrs );
	if ( ! $att ) {
		$src = function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src() : '';
		return '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $attrs['alt'] ) . '" loading="lazy">';
	}
	return wp_get_attachment_image( $att, $size, false, $attrs );
}

/**
 * Price markup used on cards.
 *
 * @param WC_Product $p Product.
 * @return string
 */
function lmz_card_price( $p ) {
	list( $price, $reg, $min, $max ) = lmz_pinfo( $p );
	if ( $min !== $max ) {
		return 'از <b class="regular">' . lmz_money( $min ) . '</b>';
	}
	if ( $reg > $price ) {
		return lmz_old_price( $reg ) . '<b>' . lmz_money( $price ) . '</b>';
	}
	return '<b class="regular">' . lmz_money( $price ) . '</b>';
}

/**
 * Quick add button (AJAX for simple products, link to the product otherwise).
 *
 * @param WC_Product $p   Product.
 * @param string     $cls Class.
 * @return string
 */
function lmz_quick_add( $p, $cls = 'pc-quick' ) {
	if ( ! $p->is_in_stock() ) {
		return '';
	}
	if ( $p->is_type( 'simple' ) && $p->is_purchasable() ) {
		return sprintf(
			'<a href="%s" data-quantity="1" data-product_id="%d" data-product_sku="%s" class="%s add_to_cart_button ajax_add_to_cart" rel="nofollow" aria-label="%s">+ افزودن سریع</a>',
			esc_url( $p->add_to_cart_url() ),
			$p->get_id(),
			esc_attr( $p->get_sku() ),
			esc_attr( $cls ),
			esc_attr( 'افزودن ' . $p->get_name() . ' به سبد' )
		);
	}
	return '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $p->get_permalink() ) . '">انتخاب گزینه‌ها</a>';
}

/**
 * Product card (grid).
 *
 * @param WC_Product $p     Product.
 * @param int        $order Position for the default sort.
 * @return string
 */
function lmz_card( $p, $order = 0 ) {
	list( $price ) = lmz_pinfo( $p );
	$url    = $p->get_permalink();
	$name   = $p->get_name();
	$stock  = $p->is_in_stock();
	$gal    = $p->get_gallery_image_ids();
	$main   = lmz_img( $p->get_image_id(), '(max-width:600px) 48vw, (max-width:1100px) 32vw, 25vw', array( 'alt' => $name ) );
	$alt    = $gal ? lmz_img( $gal[0], '(max-width:600px) 48vw, (max-width:1100px) 32vw, 25vw', array( 'class' => 'alt' ) ) : '';
	$pct    = lmz_discount( $p );
	$badge  = ! $stock ? '<span class="pc-badge tag dark">ناموجود</span>' : ( $pct ? '<span class="pc-badge save-badge">' . lmz_fa( $pct ) . '٪ تخفیف</span>' : '' );
	$wish   = '<button class="pc-wish" type="button" data-wish="' . $p->get_id() . '" aria-label="افزودن به علاقه‌مندی‌ها">' . lmz_icon( 'heart' ) . '</button>';
	return sprintf(
		'<li class="pc%s" data-price="%s" data-date="%d" data-order="%d" data-stock="%d"><div class="pc-media"><a class="pc-img" href="%s" tabindex="-1" aria-hidden="true">%s%s</a>%s%s%s</div><h3 class="pc-title"><a href="%s">%s</a></h3><p class="pc-sub">%s</p><a class="pc-price" href="%s" tabindex="-1">%s<span class="arr" aria-hidden="true">←</span></a></li>',
		$stock ? '' : ' oos',
		esc_attr( $price ),
		$p->get_id(),
		$order,
		$stock ? 1 : 0,
		esc_url( $url ),
		$main,
		$alt,
		$badge,
		$wish,
		lmz_quick_add( $p ),
		esc_url( $url ),
		esc_html( $name ),
		esc_html( lmz_card_sub( $p ) ),
		esc_url( $url ),
		lmz_card_price( $p )
	);
}

/**
 * Grid of cards.
 *
 * @param WC_Product[] $products Products.
 * @param int          $cols     Columns (3 or 4).
 * @param string       $id       Optional list ID.
 * @return string
 */
function lmz_grid( $products, $cols = 4, $id = '' ) {
	$out = '<ul class="pc-grid' . ( 4 === $cols ? '' : ' cols-' . $cols ) . '"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>';
	foreach ( array_values( $products ) as $i => $p ) {
		$out .= lmz_card( $p, $i );
	}
	return $out . '</ul>';
}

/**
 * ugmonk style row card: image, title, subtitle, price with saving.
 *
 * @param WC_Product $p     Product.
 * @param string     $badge '' | 'best' | 'new'.
 * @return string
 */
function lmz_card_row( $p, $badge = '' ) {
	list( $price, $reg, $min, $max ) = lmz_pinfo( $p );
	$url   = $p->get_permalink();
	$gal   = $p->get_gallery_image_ids();
	$sizes = '(max-width:600px) 70vw, 22vw';
	$main  = lmz_img( $p->get_image_id(), $sizes, array( 'alt' => $p->get_name() ) );
	$alt   = $gal ? lmz_img( $gal[0], $sizes, array( 'class' => 'alt' ) ) : '';
	$flag  = $badge ? '<span class="nb ' . esc_attr( $badge ) . '">' . ( 'new' === $badge ? 'جدید' : 'پرفروش' ) . '</span>' : '';
	if ( ! $p->is_in_stock() ) {
		$flag = '<span class="nb out">ناموجود</span>';
	}
	if ( $min !== $max ) {
		$pp = '<span class="now regular">از ' . lmz_money( $min ) . '</span>';
	} elseif ( $reg > $price ) {
		$pp = lmz_old_price( $reg ) . '<span class="now">' . lmz_money( $price ) . '</span><span class="save-badge">' . lmz_num( lmz_toman( $reg - $price ) ) . ' تخفیف</span><span class="pct">(' . lmz_fa( lmz_discount( $p ) ) . '٪)</span>';
	} else {
		$pp = '<span class="now regular">' . lmz_money( $price ) . '</span>';
	}
	return '<article class="rc"><a class="ph" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $main . $alt . $flag . '</a>'
		. '<h3><a href="' . esc_url( $url ) . '">' . esc_html( $p->get_name() ) . '</a></h3><p class="s">' . esc_html( lmz_card_sub( $p ) ) . '</p><div class="pp">' . $pp . '</div></article>';
}

/* ---------------------------------------------------------------- icons */

/**
 * Line icon.
 *
 * @param string $name Icon name.
 * @param string $cls  Class.
 * @return string
 */
function lmz_icon( $name, $cls = '' ) {
	$paths = array(
		'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
		'bag'       => '<path d="M5 7h14l-1 14H6z"/><path d="M9 7V6a3 3 0 0 1 6 0v1"/>',
		'menu'      => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'close'     => '<path d="M6 6l12 12M18 6 6 18"/>',
		'heart'     => '<path d="M12 20s-7-4.4-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.6-9 9-9 9z"/>',
		'arrow-r'   => '<path d="m9 6 6 6-6 6"/>',
		'arrow-l'   => '<path d="m15 6-6 6 6 6"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin'       => '<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
		'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor"/>',
		'linkedin'  => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10v7M8 7v.01M12 17v-7M12 13a3 3 0 0 1 6 0v4"/>',
		'pinterest' => '<circle cx="12" cy="12" r="9"/><path d="M11 8.5c3-1 5 .5 5 2.8 0 2.4-1.7 4-3.6 3.5-1.1-.3-1.4-1.4-1.4-1.4L9.5 20"/>',
		'spotify'   => '<circle cx="12" cy="12" r="9"/><path d="M7.5 9.5c3-1 6.5-.7 9 .8M8 12.5c2.5-.7 5.3-.4 7.4.8M8.6 15.3c2-.5 4-.3 5.6.6"/>',
		'telegram'  => '<path d="m21 4-18 7 6 2 2 6 3-4 5 4z"/><path d="m9 13 9-6"/>',
		'youtube'   => '<rect x="2.5" y="6" width="19" height="12" rx="4"/><path d="m10 9.5 5 2.5-5 2.5z" fill="currentColor"/>',
		'share'     => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 10.8 7.6-4.6M8.2 13.2l7.6 4.6"/>',
		'truck'     => '<path d="M3 6h11v9H3zM14 9h4l3 3v3h-7"/><circle cx="7" cy="17" r="1.8"/><circle cx="17" cy="17" r="1.8"/>',
		'shield'    => '<path d="M12 3 5 6v6c0 4.4 3 7.6 7 9 4-1.4 7-4.6 7-9V6z"/><path d="m9 12 2 2 4-4"/>',
		'zoom'      => '<circle cx="11" cy="11" r="6"/><path d="m20 20-4.5-4.5M11 8v6M8 11h6"/>',
		'play'      => '<path d="M7 4v16l13-8z" fill="currentColor" stroke="none"/>',
		'check'     => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
	);
	if ( 'clover' === $name ) {
		return lmz_clover();
	}
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="' . esc_attr( $cls ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>';
}

/**
 * Installment clover mark.
 *
 * @return string
 */
function lmz_clover() {
	return '<svg class="clover" viewBox="0 0 40 40" aria-hidden="true"><g fill="#1cb04f"><circle cx="20" cy="11" r="8"/><circle cx="29" cy="20" r="8"/><circle cx="20" cy="29" r="8"/><circle cx="11" cy="20" r="8"/></g><circle cx="20" cy="20" r="5" fill="#9ce76a"/></svg>';
}

/**
 * Five star rating graphic.
 *
 * @param int $n Filled stars.
 * @return string
 */
function lmz_stars( $n = 5 ) {
	$star = '<svg viewBox="0 0 20 20" aria-hidden="true"><path fill="currentColor" d="m10 1.5 2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z"/></svg>';
	$off  = str_replace( 'fill="currentColor"', 'fill="#cfc8b9"', $star );
	$n    = max( 0, min( 5, (int) $n ) );
	return '<span class="stars-svg">' . str_repeat( $star, $n ) . str_repeat( $off, 5 - $n ) . '</span>';
}

/* ---------------------------------------------------------------- shared blocks */

/**
 * Section title.
 *
 * @param string $title Title.
 * @param string $sub   Subtitle.
 * @param string $tag   Heading tag.
 * @return string
 */
function lmz_sec_title( $title, $sub = '', $tag = 'h2' ) {
	return '<div class="sec-title"><' . $tag . '>' . esc_html( $title ) . '</' . $tag . '>' . ( $sub ? '<p>' . esc_html( $sub ) . '</p>' : '' ) . '</div>';
}

/**
 * Horizontal slider that bleeds off the page, with a progress line.
 *
 * @param array  $items HTML items.
 * @param string $id    Track ID.
 * @param string $label Accessible label.
 * @return string
 */
function lmz_slider( $items, $id, $label = '' ) {
	$lis = '';
	foreach ( $items as $h ) {
		$lis .= '<li>' . $h . '</li>';
	}
	return '<div class="slider" data-slider aria-label="' . esc_attr( $label ) . '"><ul class="sl-track" id="' . esc_attr( $id ) . '">' . $lis . '</ul>'
		. '<button class="sl-btn prev" type="button" data-dir="-1" aria-label="قبلی" disabled>' . lmz_icon( 'arrow-l' ) . '</button>'
		. '<button class="sl-btn next" type="button" data-dir="1" aria-label="بعدی">' . lmz_icon( 'arrow-r' ) . '</button>'
		. '<div class="container"><div class="sl-bar" aria-hidden="true"><span></span></div></div></div>';
}

/**
 * Customer quotes slider.
 *
 * @return string
 */
function lmz_quotes_block() {
	$cards = array();
	foreach ( lmz_rows( 'home_quotes', 4 ) as $r ) {
		$cards[] = '<figure class="quote"><div class="ph"><img src="' . esc_url( $r[0] ) . '" alt="" loading="lazy"></div><blockquote>«' . esc_html( $r[1] ) . '»</blockquote><cite>' . esc_html( $r[2] ) . '<small>' . esc_html( $r[3] ) . '</small></cite></figure>';
	}
	if ( ! $cards ) {
		return '';
	}
	return '<section class="sec"><div class="container"><div class="stars-head">' . lmz_stars( 5 ) . '</div><div class="sec-title sm"><h2>' . esc_html( lmz( 'home_quotes_h' ) ) . '</h2><p>' . esc_html( lmz( 'home_quotes_sub' ) ) . '</p></div></div>'
		. lmz_slider( $cards, 'sl-quotes', 'نظرات مشتریان' ) . '</section>';
}

/**
 * Studio story band.
 *
 * @param string $h Heading tag.
 * @return string
 */
function lmz_story_band( $h = 'h2' ) {
	return '<section class="story"><img src="' . esc_url( lmz( 'home_story_img' ) ) . '" alt="" loading="lazy"><div class="in"><' . $h . '>' . esc_html( lmz( 'home_story_h' ) ) . '</' . $h . '><p>' . esc_html( lmz( 'home_story_text' ) ) . '</p></div></section>';
}

/**
 * Partner logos strip.
 *
 * @return string
 */
function lmz_logos_strip() {
	$imgs = '';
	foreach ( lmz_rows( 'home_logos', 1 ) as $r ) {
		$imgs .= '<img src="' . esc_url( $r[0] ) . '" alt="' . esc_attr( pathinfo( wp_parse_url( $r[0], PHP_URL_PATH ), PATHINFO_FILENAME ) ) . '" height="44" loading="lazy">';
	}
	return $imgs ? '<section class="logos" aria-label="برندهای همکار"><div class="container"><span>' . esc_html( lmz( 'home_logos_label' ) ) . '</span><div class="row">' . $imgs . '</div></div></section>' : '';
}

/**
 * Social icons.
 *
 * @return string
 */
function lmz_social_links() {
	$out = '';
	foreach ( array( 'instagram' => 'اینستاگرام', 'linkedin' => 'لینکدین', 'pinterest' => 'پینترست', 'spotify' => 'اسپاتیفای', 'telegram' => 'تلگرام', 'youtube' => 'یوتیوب' ) as $k => $label ) {
		$u = lmz( 'soc_' . $k );
		if ( $u ) {
			$out .= '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $label ) . '">' . lmz_icon( $k ) . '</a>';
		}
	}
	return '<div class="social">' . $out . '</div>';
}

/**
 * Contact channel list built from the contact settings.
 *
 * @return array [ icon, title, value, url, note ]
 */
function lmz_channels() {
	$c = array();
	if ( lmz( 'ch_telegram' ) ) {
		$c[] = array( 'telegram', 'تلگرام پشتیبانی', lmz( 'ch_telegram' ) . '@', 'https://t.me/' . lmz( 'ch_telegram' ), 'پاسخ سریع در ساعات کاری' );
	}
	if ( lmz( 'ch_instagram' ) ) {
		$c[] = array( 'instagram', 'اینستاگرام', lmz( 'ch_instagram' ) . '@', 'https://www.instagram.com/' . lmz( 'ch_instagram' ), 'پیام مستقیم در دایرکت' );
	}
	if ( lmz( 'ch_phone' ) ) {
		$c[] = array( 'phone', 'تماس تلفنی', lmz( 'ch_phone' ), 'tel:' . lmz( 'ch_phone_raw' ), lmz( 'ch_hours' ) );
	}
	if ( lmz( 'ch_email' ) ) {
		$c[] = array( 'mail', 'ایمیل پشتیبانی', lmz( 'ch_email' ), 'mailto:' . lmz( 'ch_email' ), 'پاسخ تا ۲۴ ساعت کاری' );
	}
	if ( lmz( 'ch_channel' ) ) {
		$c[] = array( 'telegram', 'کانال تلگرام', lmz( 'ch_channel' ) . '@', 'https://t.me/' . lmz( 'ch_channel' ), 'اخبار، جشنواره‌ها و تازه‌ها' );
	}
	return $c;
}

/**
 * Contact channel cards section.
 *
 * @return string
 */
function lmz_contact_channels() {
	$cards = '';
	foreach ( lmz_channels() as $ch ) {
		$ext    = 0 === strpos( $ch[3], 'http' ) ? ' target="_blank" rel="noopener"' : '';
		$cards .= '<a class="ch-card" href="' . esc_url( $ch[3], array( 'http', 'https', 'tel', 'mailto' ) ) . '"' . $ext . '><span class="ic">' . lmz_icon( $ch[0] ) . '</span><span><b>' . esc_html( $ch[1] ) . '</b><span class="v" dir="ltr">' . esc_html( $ch[2] ) . '</span><small>' . esc_html( $ch[4] ) . '</small></span></a>';
	}
	return '<section class="sec" style="padding-top:40px"><div class="container">' . lmz_sec_title( lmz( 'ch_title' ), lmz( 'ch_sub' ) ) . '<div class="channels">' . $cards . '</div></div></section>';
}

/**
 * FAQ accordion plus FAQPage schema.
 *
 * @param string $key   Setting key (Q | A rows).
 * @param string $title Title.
 * @return string
 */
function lmz_faq_block( $key, $title = 'سوالات متداول' ) {
	$rows = lmz_rows( $key, 2 );
	if ( ! $rows ) {
		return '';
	}
	$qs = '';
	$ld = array();
	foreach ( $rows as $r ) {
		$qs  .= '<details><summary>' . esc_html( $r[0] ) . '</summary><div class="a">' . esc_html( $r[1] ) . '</div></details>';
		$ld[] = array( '@type' => 'Question', 'name' => $r[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $r[1] ) );
	}
	$schema = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $ld );
	return '<section class="sec" id="faq"><div class="container">' . lmz_sec_title( $title ) . '<div class="faq">' . $qs . '</div></div></section>'
		. '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE ) . '</script>';
}

/**
 * Breadcrumb trail with BreadcrumbList schema.
 *
 * @param array $items [ [ label, url or '' ], ... ].
 * @return string
 */
function lmz_crumbs( $items ) {
	$parts = array();
	$ld    = array();
	$n     = count( $items );
	foreach ( array_values( $items ) as $i => $it ) {
		$parts[] = $it[1] ? '<a href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>' : '<span aria-current="page">' . esc_html( $it[0] ) . '</span>';
		if ( $i < $n - 1 ) {
			$parts[] = '<span aria-hidden="true">/</span>';
		}
		$row = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => wp_strip_all_tags( $it[0] ) );
		if ( $it[1] ) {
			$row['item'] = $it[1];
		}
		$ld[] = $row;
	}
	return '<nav class="crumbs" aria-label="مسیر">' . implode( '', $parts ) . '</nav>'
		. '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $ld ), JSON_UNESCAPED_UNICODE ) . '</script>';
}

/**
 * Simple page header.
 *
 * @param string $title Title.
 * @param string $sub   Subtitle.
 * @return string
 */
function lmz_simple_head( $title, $sub = '' ) {
	return '<header class="phead stack"><h1>' . esc_html( $title ) . '</h1>' . ( $sub ? '<p>' . esc_html( $sub ) . '</p>' : '' ) . '</header>';
}

/**
 * Remove long dashes from text: number ranges get "تا", separators become a comma.
 *
 * @param string $html Markup.
 * @return string
 */
function lmz_dedash( $html ) {
	return preg_replace_callback(
		'/>([^<]+)</u',
		function ( $m ) {
			$t = preg_replace( '/([0-9\x{06F0}-\x{06F9}])\s*[\x{2013}\x{2014}]\s*([0-9\x{06F0}-\x{06F9}])/u', '$1 تا $2', $m[1] );
			$t = preg_replace( '/\s+[\x{2013}\x{2014}]\s+/u', '، ', $t );
			$t = preg_replace( '/[\x{2013}\x{2014}]/u', '، ', $t );
			return '>' . $t . '<';
		},
		$html
	);
}

/* ---------------------------------------------------------------- posts */

/**
 * Journal card for a post.
 *
 * @param WP_Post|int $post    Post.
 * @param string      $tag     Heading tag.
 * @param bool        $feature Large feature card.
 * @return string
 */
function lmz_post_card( $post, $tag = 'h3', $feature = false ) {
	$post  = get_post( $post );
	$cats  = wp_list_pluck( get_the_category( $post->ID ), 'name' );
	$url   = get_permalink( $post );
	$words = count( preg_split( '/\s+/u', wp_strip_all_tags( $post->post_content ), -1, PREG_SPLIT_NO_EMPTY ) );
	$img   = get_the_post_thumbnail( $post, $feature ? 'large' : 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) );
	return '<article class="jcard' . ( $feature ? ' jfeature' : '' ) . '" data-cats="' . esc_attr( implode( '|', $cats ) ) . '"><a class="ph" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>'
		. '<div><div class="meta"><span>' . esc_html( implode( '، ', $cats ) ) . '</span><time datetime="' . esc_attr( get_the_date( 'Y-m-d', $post ) ) . '">' . esc_html( lmz_jdate( get_post_time( 'U', false, $post ) ) ) . '</time><span>' . esc_html( lmz_fa( max( 1, (int) round( $words / 200 ) ) ) ) . ' دقیقه مطالعه</span></div>'
		. '<' . $tag . '><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $post ) ) . '</a></' . $tag . '><p>' . esc_html( wp_trim_words( get_the_excerpt( $post ), 40 ) ) . '</p></div></article>';
}
