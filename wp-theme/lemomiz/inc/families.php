<?php
/**
 * Product families: separate simple products that are really colours / sizes of one item
 * (desk pads, mouse pads, coasters, slim notepads). The product page shows them as
 * colour and size cards and switches between them in place.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

/**
 * Family definitions.
 *
 * @return array
 */
function lmz_family_def() {
	return array(
		'deskpad' => array(
			'title' => 'دسک پد نمدی لمومیز',
			'sizes' => array( 's' => 'کوچک', 'sm' => 'متوسط ویژه', 'l' => 'بزرگ', 'xl' => 'خیلی بزرگ' ),
			'tags'  => array( 'l' => array( 'پرفروش‌ترین', '' ), 'xl' => array( 'بهترین ارزش', 'dark' ) ),
		),
		'mouspad' => array(
			'title' => 'ماوس پد نمدی لمومیز',
			'sizes' => array( 's' => 'کوچک', 'l' => 'بزرگ' ),
			'tags'  => array( 'l' => array( 'پرفروش‌ترین', '' ) ),
		),
		'coaster' => array(
			'title' => 'زیرلیوانی نمدی لمومیز',
			'sizes' => array( '1' => 'تکی', '4' => 'پک ۴ تایی' ),
			'tags'  => array( '4' => array( 'بهترین ارزش', 'dark' ) ),
		),
	);
}

/**
 * Colour names by key.
 *
 * @return array
 */
function lmz_color_names() {
	return array( 'd' => 'خاکستری تیره', 'l' => 'خاکستری روشن', 'silver' => 'نقره‌ای', 'gold' => 'طلایی', 'black' => 'مشکی' );
}

/**
 * Colour bar background and text colour.
 *
 * @param string $label Colour name.
 * @return array
 */
function lmz_color_bar( $label ) {
	$map = array(
		'خاکستری تیره' => array( '#3d3d3b', '#fff' ),
		'خاکستری روشن' => array( '#cfcdc6', '#111' ),
		'مشکی'         => array( '#151515', '#fff' ),
		'سفید'         => array( '#f1efe9', '#111' ),
		'نقره‌ای'      => array( '#c9cbcd', '#111' ),
		'طلایی'        => array( '#c8a456', '#111' ),
	);
	return isset( $map[ $label ] ) ? $map[ $label ] : array( '#ddd', '#111' );
}

/**
 * Family key of a product slug: [ kind, colour, size ].
 *
 * @param string $slug Product slug.
 * @return array|null
 */
function lmz_fam_key( $slug ) {
	if ( preg_match( '/^(deskpad|mouspad)-f-([dl])-(s|sm|l|xl)$/', $slug, $m ) ) {
		return array( $m[1], $m[2], $m[3] );
	}
	if ( preg_match( '/^coasters?-f-([dl])-(1|4)$/', $slug, $m ) ) {
		return array( 'coaster', $m[1], $m[2] );
	}
	return null;
}

/**
 * Slug of a family member.
 *
 * @param string $kind  Kind.
 * @param string $color Colour key.
 * @param string $size  Size key.
 * @return string
 */
function lmz_fam_slug( $kind, $color, $size ) {
	if ( 'coaster' === $kind ) {
		return '1' === $size ? 'coaster-f-' . $color . '-1' : 'coasters-f-' . $color . '-4';
	}
	return $kind . '-f-' . $color . '-' . $size;
}

/**
 * Colour and size options for the product page.
 *
 * @param WC_Product $p Product.
 * @return array [ colors, sizes, family map, members ]
 */
function lmz_variant_model( $p ) {
	$colors  = array();
	$sizes   = array();
	$map     = array();
	$members = array( $p );
	if ( ! lmz( 'pdp_pickers' ) || ! $p->is_type( 'simple' ) ) {
		return array( $colors, $sizes, $map, $members );
	}
	$slug  = $p->get_slug();
	$names = lmz_color_names();
	$fk    = lmz_fam_key( $slug );
	if ( $fk ) {
		list( $kind, $col, $size ) = $fk;
		$def = lmz_family_def()[ $kind ];
		foreach ( array( 'l', 'd' ) as $c ) {
			$q = lmz_product( lmz_fam_slug( $kind, $c, $size ) );
			if ( $q ) {
				$colors[] = array( 'p' => $q, 'label' => $names[ $c ], 'active' => $c === $col, 'ck' => $c );
			}
		}
		foreach ( $def['sizes'] as $key => $label ) {
			$q = lmz_product( lmz_fam_slug( $kind, $col, $key ) );
			if ( $q ) {
				$sizes[] = array( 'p' => $q, 'label' => $label, 'active' => $key === $size, 'tag' => isset( $def['tags'][ $key ] ) ? $def['tags'][ $key ] : null, 'sk' => (string) $key );
			}
		}
		foreach ( array( 'd', 'l' ) as $c ) {
			foreach ( array_keys( $def['sizes'] ) as $key ) {
				$q = lmz_product( lmz_fam_slug( $kind, $c, $key ) );
				if ( $q ) {
					$map[ $c . '|' . $key ] = $q->get_id();
					$members[]              = $q;
				}
			}
		}
		if ( count( $colors ) < 2 && count( $sizes ) < 2 ) {
			return array( array(), array(), array(), array( $p ) );
		}
		return array( $colors, $sizes, $map, $members );
	}
	if ( preg_match( '/^notepad-slim-(silver|gold|black)$/', $slug, $m ) ) {
		foreach ( array( 'silver', 'gold', 'black' ) as $c ) {
			$q = lmz_product( 'notepad-slim-' . $c );
			if ( $q ) {
				$colors[]  = array( 'p' => $q, 'label' => $names[ $c ], 'active' => $c === $m[1], 'ck' => '' );
				$members[] = $q;
			}
		}
	}
	return array( count( $colors ) > 1 ? $colors : array(), array(), array(), $members );
}

/**
 * Compact catalogue of the family members for pdp.js.
 *
 * @param WC_Product[] $members Products.
 * @return array
 */
function lmz_pdp_catalog( $members ) {
	$out = array();
	foreach ( $members as $q ) {
		list( $price, $reg ) = lmz_pinfo( $q );
		$ids  = array_merge( array( $q->get_image_id() ), $q->get_gallery_image_ids() );
		$ids  = array_slice( array_filter( $ids ), 0, 10 );
		$imgs = array();
		$ths  = array();
		foreach ( $ids as $aid ) {
			$imgs[] = wp_get_attachment_image_url( $aid, 'woocommerce_single' );
			$ths[]  = wp_get_attachment_image_url( $aid, 'woocommerce_gallery_thumbnail' );
		}
		$out[ $q->get_id() ] = array(
			'name'    => $q->get_name(),
			'price'   => lmz_toman( $price ),
			'reg'     => lmz_toman( $reg ),
			'inStock' => $q->is_in_stock(),
			'url'     => $q->get_permalink(),
			'imgs'    => $imgs,
			'thumbs'  => $ths,
			'tier'    => lmz_tier_eligible( $q ) ? 1 : 0,
		);
	}
	return $out;
}

/**
 * Size outline drawn to scale.
 *
 * @param WC_Product $q   Product.
 * @param string     $key Size key.
 * @return string
 */
function lmz_size_icon( $q, $key ) {
	$wh = lmz_dims_wh( $q );
	if ( $wh ) {
		$scale = 64 / max( $wh[0], $wh[1] );
		$bw    = max( 18, (int) round( $wh[0] * $scale ) );
		$bh    = max( 14, (int) round( $wh[1] * $scale ) );
		return '<span class="sz-ico" style="width:' . $bw . 'px;height:' . $bh . 'px">' . lmz_fa( $wh[1] ) . '×' . lmz_fa( $wh[0] ) . '</span>';
	}
	return '<span class="sz-ico multi">' . str_repeat( '<i></i>', '4' === $key ? 4 : 1 ) . '</span>';
}

/**
 * Quantity cards (multi-buy tiers).
 *
 * @param WC_Product $q Product.
 * @return string
 */
function lmz_qty_cards( $q ) {
	if ( ! lmz( 'pdp_qty_cards' ) || ! lmz( 'tiers_on' ) || ! lmz_tier_eligible( $q ) ) {
		return '';
	}
	list( $price, $reg ) = lmz_pinfo( $q );
	$out = '';
	$ns  = array_filter( array_map( 'intval', explode( ',', (string) lmz( 'tiers_cards' ) ) ) );
	foreach ( array_values( $ns ) as $i => $n ) {
		$pct   = lmz_tier_pct( $n );
		$total = $pct ? lmz_thousand( $reg * ( 1 - $pct / 100 ) ) * $n : $price * $n;
		$total = min( $total, $price * $n );
		$save  = $reg * $n - $total;
		$badge = $save > 0 ? '<span class="save-badge">' . lmz_num( lmz_toman( $save ) ) . ' صرفه‌جویی</span>' : '';
		$unit  = $n > 1 ? 'هر عدد ' . lmz_num( lmz_toman( $total / $n ) ) : 'تک';
		$out  .= '<button type="button" class="qty-card' . ( 0 === $i ? ' active' : '' ) . '" data-qty-pick="' . $n . '" aria-pressed="' . ( 0 === $i ? 'true' : 'false' ) . '">' . $badge . '<b>' . lmz_fa( $n ) . ' عدد</b><small>' . $unit . '</small></button>';
	}
	return $out ? '<h3 class="opt-title">تعداد</h3><div class="qty-cards">' . $out . '</div>' : '';
}

/**
 * Colour and size cards.
 *
 * @param array $colors Colour options.
 * @param array $sizes  Size options.
 * @return string
 */
function lmz_variant_pickers( $colors, $sizes ) {
	$out = '';
	if ( $colors ) {
		$cards  = '';
		$active = '';
		foreach ( $colors as $c ) {
			list( $bg, $fg ) = lmz_color_bar( $c['label'] );
			$q    = $c['p'];
			$oos  = ! $q->is_in_stock();
			if ( $c['active'] ) {
				$active = $c['label'];
			}
			$cards .= '<button type="button" class="fmt' . ( $c['active'] ? ' active' : '' ) . ( $oos ? ' oos' : '' ) . '" data-go="' . $q->get_id() . '"' . ( $c['ck'] ? ' data-ck="' . esc_attr( $c['ck'] ) . '"' : '' ) . ' aria-pressed="' . ( $c['active'] ? 'true' : 'false' ) . '">'
				. '<span class="ph">' . lmz_img( $q->get_image_id(), '120px', array(), 'woocommerce_gallery_thumbnail' ) . '</span><span class="bar" style="background:' . esc_attr( $bg ) . ';color:' . esc_attr( $fg ) . '">' . esc_html( $c['label'] ) . '</span>'
				. ( $oos ? '<span class="fmt-oos">ناموجود</span>' : '' ) . '</button>';
		}
		$out .= '<h3 class="opt-title">رنگ: <b data-color-label>' . esc_html( $active ) . '</b></h3><div class="fmts">' . $cards . '</div>';
	}
	if ( $sizes ) {
		$cards  = '';
		$active = '';
		foreach ( $sizes as $z ) {
			$q = $z['p'];
			$d = lmz_dims( $q );
			$t = $z['label'] . ( $d ? '، ' . $d : '' );
			if ( $z['active'] ) {
				$active = $t;
			}
			$tag    = $z['tag'] ? '<span class="tag ' . esc_attr( $z['tag'][1] ) . '">' . esc_html( $z['tag'][0] ) . '</span>' : '';
			$cards .= '<button type="button" class="szc' . ( $z['active'] ? ' active' : '' ) . ( $q->is_in_stock() ? '' : ' oos' ) . '" data-go="' . $q->get_id() . '" data-sk="' . esc_attr( $z['sk'] ) . '" data-size-text="' . esc_attr( $t ) . '" aria-pressed="' . ( $z['active'] ? 'true' : 'false' ) . '">' . $tag
				. '<span class="t"><b>' . esc_html( $z['label'] ) . '</b><small>' . esc_html( $d ? $d : ( '4' === $z['sk'] ? 'پک ۴ عددی' : 'تکی' ) ) . '</small></span>' . lmz_size_icon( $q, $z['sk'] ) . '</button>';
		}
		$out .= '<h3 class="opt-title">سایز: <b data-size-label>' . esc_html( $active ) . '</b></h3><div class="szcs">' . $cards . '</div>';
	}
	return $out;
}

/**
 * Price block of the product summary.
 *
 * @param WC_Product $p Product.
 * @return string
 */
function lmz_price_block( $p ) {
	list( $price, $reg, $min, $max ) = lmz_pinfo( $p );
	$sale = '';
	if ( $min !== $max ) {
		$row = '<span class="now regular">از ' . lmz_money( $min ) . ' تا ' . lmz_money( $max ) . '</span>';
	} elseif ( $reg > $price ) {
		if ( lmz( 'fest_on' ) && lmz( 'pdp_sale_line' ) ) {
			$sale = '<div class="sale-line">' . esc_html( lmz( 'fest_name' ) . ' · ' . lmz( 'fest_ends_text' ) ) . '</div>';
		}
		$row = lmz_old_price( $reg ) . '<span class="now">' . lmz_money( $price ) . '</span><span class="save-badge">' . lmz_num( lmz_toman( $reg - $price ) ) . ' تومان صرفه‌جویی</span><span class="pct">(' . lmz_fa( lmz_discount( $p ) ) . '٪ تخفیف)</span>';
	} else {
		$row = '<span class="now regular">' . lmz_money( $price ) . '</span>';
	}
	return $sale . '<div class="price-row" data-price-row>' . $row . '</div>';
}

/**
 * Rail of product cards with arrows.
 *
 * @param string       $title    Title.
 * @param string       $sub      Subtitle.
 * @param WC_Product[] $products Products.
 * @param string       $rid      Rail ID.
 * @return string
 */
function lmz_rail( $title, $sub, $products, $rid ) {
	if ( ! $products ) {
		return '';
	}
	$cards = '';
	foreach ( $products as $p ) {
		list( $price, $reg ) = lmz_pinfo( $p );
		$url   = $p->get_permalink();
		$pct   = lmz_discount( $p );
		$flag  = ! $p->is_in_stock() ? '<span class="flag tag dark">ناموجود</span>' : ( $pct ? '<span class="flag save-badge">' . lmz_fa( $pct ) . '٪ تخفیف</span>' : '' );
		$pp    = $reg > $price ? lmz_old_price( $reg ) . '<b>' . lmz_money( $price ) . '</b>' : '<b class="regular">' . lmz_money( $price ) . '</b>';
		$cards .= '<div class="rcard"><div class="ph"><a href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . lmz_img( $p->get_image_id() ) . '</a>' . $flag . lmz_quick_add( $p, 'quick' ) . '</div><h3><a href="' . esc_url( $url ) . '">' . esc_html( $p->get_name() ) . '</a></h3><div class="pp">' . $pp . '</div></div>';
	}
	return '<section class="sec"><div class="container"><div class="sec-head"><div><h2>' . esc_html( $title ) . '</h2>' . ( $sub ? '<p>' . esc_html( $sub ) . '</p>' : '' ) . '</div>'
		. '<div class="nav"><button class="round-btn" data-rail="' . esc_attr( $rid ) . '" data-dir="1" aria-label="قبلی">' . lmz_icon( 'arrow-r' ) . '</button><button class="round-btn" data-rail="' . esc_attr( $rid ) . '" data-dir="-1" aria-label="بعدی">' . lmz_icon( 'arrow-l' ) . '</button></div></div>'
		. '<div class="rail" id="' . esc_attr( $rid ) . '">' . $cards . '</div></div></section>';
}
