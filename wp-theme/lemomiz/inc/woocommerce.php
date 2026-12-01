<?php
/**
 * WooCommerce integration: multi-buy pricing, free shipping, checkout gift offer,
 * shipping progress bar, cart fragments, account order cards and modals.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

/* ---------------------------------------------------------------- general */

add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
add_filter( 'loop_shop_per_page', function () { return 24; } );
add_filter( 'woocommerce_show_page_title', '__return_false' );
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * WooCommerce breadcrumb in the theme's markup.
 */
function lmz_wc_crumbs() {
	woocommerce_breadcrumb(
		array(
			'wrap_before' => '<nav class="crumbs" aria-label="مسیر">',
			'wrap_after'  => '</nav>',
			'delimiter'   => '<span aria-hidden="true">/</span>',
			'before'      => '',
			'after'       => '',
			'home'        => 'خانه',
		)
	);
}

/* ---------------------------------------------------------------- multi-buy tiers */

/**
 * Tier map: quantity => percent, ascending.
 *
 * @return array
 */
function lmz_tier_map() {
	$map = array();
	foreach ( explode( ',', (string) lmz( 'tiers' ) ) as $pair ) {
		$pair = explode( ':', trim( $pair ) );
		if ( 2 === count( $pair ) && (int) $pair[0] > 1 && (float) $pair[1] > 0 ) {
			$map[ (int) $pair[0] ] = min( 90, (float) $pair[1] );
		}
	}
	ksort( $map );
	return $map;
}

/**
 * Percent for a quantity (highest tier not above it).
 *
 * @param int $qty Quantity.
 * @return float
 */
function lmz_tier_pct( $qty ) {
	$pct = 0;
	foreach ( lmz_tier_map() as $q => $p ) {
		if ( $qty >= $q ) {
			$pct = $p;
		}
	}
	return $pct;
}

/**
 * Whether a product takes part in multi-buy pricing.
 *
 * @param WC_Product $p Product.
 * @return bool
 */
function lmz_tier_eligible( $p ) {
	$cats = lmz_list( 'tiers_cats' );
	if ( ! $cats ) {
		return true;
	}
	$id = $p->get_parent_id() ? $p->get_parent_id() : $p->get_id();
	return has_term( $cats, 'product_cat', $id );
}

add_action( 'woocommerce_before_calculate_totals', 'lmz_apply_tiers', 20 );

/**
 * Reprice cart lines by quantity tier (from the regular price).
 *
 * @param WC_Cart $cart Cart.
 */
function lmz_apply_tiers( $cart ) {
	if ( ! lmz( 'tiers_on' ) || ( is_admin() && ! wp_doing_ajax() ) ) {
		return;
	}
	foreach ( $cart->get_cart() as $key => $item ) {
		$p   = $item['data'];
		$pct = lmz_tier_pct( (int) $item['quantity'] );
		if ( ! $pct || ! lmz_tier_eligible( $p ) ) {
			continue;
		}
		$reg = (float) $p->get_regular_price();
		$new = lmz_thousand( $reg * ( 1 - $pct / 100 ) );
		if ( $reg > 0 && $new < (float) $p->get_price() ) {
			$p->set_price( $new );
		}
	}
}

add_filter( 'woocommerce_cart_item_price', 'lmz_cart_item_price', 10, 2 );

/**
 * Show the regular price struck through when a tier applies.
 *
 * @param string $html Price HTML.
 * @param array  $item Cart item.
 * @return string
 */
function lmz_cart_item_price( $html, $item ) {
	$p   = $item['data'];
	$pct = lmz( 'tiers_on' ) ? lmz_tier_pct( (int) $item['quantity'] ) : 0;
	if ( ! $pct || ! lmz_tier_eligible( $p ) || (float) $p->get_price() >= (float) $p->get_regular_price() ) {
		return $html;
	}
	return lmz_old_price( $p->get_regular_price() ) . ' ' . lmz_money( $p->get_price() ) . '<small class="tier-note">' . lmz_fa( $pct ) . '٪ تخفیف خرید چندتایی</small>';
}

/* ---------------------------------------------------------------- checkout gift offer */

/**
 * Gift product IDs.
 *
 * @return int[]
 */
function lmz_gift_ids() {
	return array_map(
		function ( $p ) { return $p->get_id(); },
		lmz_products( lmz_list( 'go_products' ) )
	);
}

/**
 * Cart line of the chosen gift, if any.
 *
 * @return array|null
 */
function lmz_gift_line() {
	if ( ! lmz( 'go_on' ) || ! WC()->cart ) {
		return null;
	}
	$ids = lmz_gift_ids();
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( in_array( (int) $item['product_id'], $ids, true ) || in_array( (int) $item['variation_id'], $ids, true ) ) {
			return $item;
		}
	}
	return null;
}

add_action( 'woocommerce_cart_calculate_fees', 'lmz_gift_fee' );

/**
 * Product discount for the chosen gift (percent or amount).
 *
 * @param WC_Cart $cart Cart.
 */
function lmz_gift_fee( $cart ) {
	$line = lmz_gift_line();
	$type = lmz( 'go_type' );
	if ( ! $line || ! in_array( $type, array( 'product_percent', 'product_amount' ), true ) ) {
		return;
	}
	$unit = (float) $line['data']->get_price();
	$v    = (float) lmz( 'go_value' );
	$off  = 'product_percent' === $type ? $unit * min( 100, $v ) / 100 : min( $unit, lmz_store_amount( $v ) );
	if ( $off > 0 ) {
		$cart->add_fee( lmz( 'go_label' ), -$off, false );
	}
}

add_filter( 'woocommerce_package_rates', 'lmz_shipping_rates', 100, 2 );

/**
 * Free shipping above the threshold, and the gift's shipping discount.
 *
 * @param WC_Shipping_Rate[] $rates   Rates.
 * @param array              $package Package.
 * @return array
 */
function lmz_shipping_rates( $rates, $package ) {
	$sub  = lmz_toman( WC()->cart ? WC()->cart->get_displayed_subtotal() : 0 );
	$free = lmz( 'ship_auto_free' ) && (float) lmz( 'ship_threshold' ) > 0 && $sub >= (float) lmz( 'ship_threshold' );
	$line = lmz_gift_line();
	$type = lmz( 'go_type' );
	foreach ( $rates as $id => $rate ) {
		if ( 'local_pickup' === $rate->get_method_id() ) {
			continue;
		}
		$cost = (float) $rate->get_cost();
		if ( $cost <= 0 ) {
			continue;
		}
		$new = $cost;
		if ( $free || ( $line && 'shipping_free' === $type ) ) {
			$new = 0;
		} elseif ( $line && 'shipping_amount' === $type ) {
			$new = max( 0, $cost - lmz_store_amount( (float) lmz( 'go_value' ) ) );
		}
		if ( $new !== $cost ) {
			$ratio = $cost > 0 ? $new / $cost : 0;
			$rate->set_cost( $new );
			$taxes = array();
			foreach ( $rate->get_taxes() as $k => $t ) {
				$taxes[ $k ] = $t * $ratio;
			}
			$rate->set_taxes( $taxes );
			if ( 0.0 === (float) $new ) {
				$rate->set_label( $rate->get_label() . '، ' . lmz( 'ship_free_label' ) );
			}
			$rates[ $id ] = $rate;
		}
	}
	return $rates;
}

add_action( 'woocommerce_before_checkout_form', 'lmz_gift_offer', 5 );

/**
 * Gift offer box above the checkout form.
 */
function lmz_gift_offer() {
	if ( ! lmz( 'go_on' ) || WC()->cart->is_empty() ) {
		return;
	}
	if ( lmz_toman( WC()->cart->get_displayed_subtotal() ) < (float) lmz( 'go_min' ) ) {
		return;
	}
	$line   = lmz_gift_line();
	$picked = $line ? (int) ( $line['variation_id'] ? $line['variation_id'] : $line['product_id'] ) : 0;
	$cards  = '';
	foreach ( lmz_products( lmz_list( 'go_products' ) ) as $p ) {
		if ( ! $p->is_in_stock() ) {
			continue;
		}
		list( $price, $reg ) = lmz_pinfo( $p );
		$on     = $picked === $p->get_id();
		$cards .= '<div class="gift-card' . ( $on ? ' picked' : '' ) . '">' . lmz_img( $p->get_image_id(), '96px' ) . '<div class="gc-t"><b>' . esc_html( $p->get_name() ) . '</b><span class="gc-p">' . ( $reg > $price ? lmz_old_price( $reg ) . ' ' : '' ) . lmz_money( $price ) . '</span></div>'
			. '<button type="button" class="btn' . ( $on ? ' btn-outline' : '' ) . '" data-gift-pick="' . $p->get_id() . '"' . ( $on ? ' disabled' : '' ) . '>' . ( $on ? 'انتخاب شد ✓' : 'انتخاب هدیه' ) . '</button></div>';
	}
	if ( ! $cards ) {
		return;
	}
	echo '<section class="gift-offer' . ( $line ? ' on' : '' ) . '" id="checkout-gift"><h3>' . esc_html( lmz( 'go_title' ) ) . '</h3><p>' . esc_html( $line ? lmz( 'go_done' ) : lmz( 'go_text' ) ) . '</p><div class="gift-cards">' . $cards . '</div></section>'; // phpcs:ignore
}

add_action( 'wp_ajax_lmz_pick_gift', 'lmz_pick_gift' );
add_action( 'wp_ajax_nopriv_lmz_pick_gift', 'lmz_pick_gift' );

/**
 * Put the chosen gift in the cart (one gift at a time).
 */
function lmz_pick_gift() {
	check_ajax_referer( 'lmz', 'nonce' );
	$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$ids = lmz_gift_ids();
	if ( ! $id || ! in_array( $id, $ids, true ) ) {
		wp_send_json_error();
	}
	foreach ( WC()->cart->get_cart() as $key => $item ) {
		if ( in_array( (int) $item['product_id'], $ids, true ) || in_array( (int) $item['variation_id'], $ids, true ) ) {
			WC()->cart->remove_cart_item( $key );
		}
	}
	$ok = WC()->cart->add_to_cart( $id, 1 );
	wp_send_json( array( 'success' => (bool) $ok ) );
}

/* ---------------------------------------------------------------- free shipping progress bar */

/**
 * Progress bar towards free shipping.
 *
 * @return string
 */
function lmz_ship_bar() {
	$t = (float) lmz( 'ship_threshold' );
	if ( $t <= 0 || ! WC()->cart || WC()->cart->is_empty() ) {
		return '';
	}
	$total = lmz_toman( WC()->cart->get_displayed_subtotal() );
	$pct   = (int) min( 100, round( $total / $t * 100 ) );
	$done  = $total >= $t;
	$msg   = $done ? '<span class="sb-ic">🚚</span> ' . esc_html( lmz( 'ship_bar_done' ) )
		: '<span class="sb-ic">🚚</span> ' . str_replace( '{amount}', '<b>' . lmz_num( $t - $total ) . ' تومان</b>', esc_html( lmz( 'ship_bar_text' ) ) );
	return '<div class="ship-bar' . ( $done ? ' done' : '' ) . '"><p>' . $msg . '</p><div class="sb-track"><div class="sb-fill" style="width:' . $pct . '%"></div><span class="sb-dot" style="right:' . $pct . '%">' . lmz_fa( $pct ) . '٪</span></div></div>';
}

add_action(
	'woocommerce_before_mini_cart',
	function () {
		if ( lmz( 'ship_bar_mini' ) ) {
			echo lmz_ship_bar(); // phpcs:ignore
		}
	}
);
add_action(
	'woocommerce_before_cart_totals',
	function () {
		if ( lmz( 'ship_bar_cart' ) ) {
			echo lmz_ship_bar(); // phpcs:ignore
		}
	}
);
add_action(
	'woocommerce_checkout_before_order_review',
	function () {
		if ( lmz( 'ship_bar_checkout' ) ) {
			echo '<div class="lmz-ship-co">' . lmz_ship_bar() . '</div>'; // phpcs:ignore
		}
	}
);
add_filter(
	'woocommerce_update_order_review_fragments',
	function ( $f ) {
		if ( lmz( 'ship_bar_checkout' ) ) {
			$f['.lmz-ship-co'] = '<div class="lmz-ship-co">' . lmz_ship_bar() . '</div>';
		}
		return $f;
	}
);

add_filter( 'woocommerce_add_to_cart_fragments', 'lmz_cart_fragments' );

/**
 * Keep the header counter in sync after AJAX cart changes.
 *
 * @param array $f Fragments.
 * @return array
 */
function lmz_cart_fragments( $f ) {
	$n = WC()->cart->get_cart_contents_count();
	$f['span.cart-count'] = '<span class="cart-count" data-count="' . (int) $n . '">' . esc_html( lmz_fa( $n ) ) . '</span>';
	return $f;
}

/* ---------------------------------------------------------------- order tracking page */

add_filter( 'the_content', 'lmz_tracking_channels', 30 );

/**
 * Contact channels under the order tracking form.
 *
 * @param string $html Content.
 * @return string
 */
function lmz_tracking_channels( $html ) {
	global $post;
	if ( lmz( 'ch_on_tracking' ) && is_page() && $post && has_shortcode( $post->post_content, 'woocommerce_order_tracking' ) && ! is_page_template( 'page-templates/template-tracking.php' ) ) {
		$html .= lmz_contact_channels();
	}
	return $html;
}

/* ---------------------------------------------------------------- account: order cards and modal */

/**
 * Status chip class.
 *
 * @param WC_Order $o Order.
 * @return string
 */
function lmz_status_class( $o ) {
	$s = $o->get_status();
	return 'completed' === $s ? 'done' : $s;
}

/**
 * Order card for the account pages.
 *
 * @param WC_Order $o Order.
 * @return string
 */
function lmz_order_card( $o ) {
	$thumbs = '';
	$n      = 0;
	foreach ( $o->get_items() as $item ) {
		$p = $item->get_product();
		if ( $p && $n++ < 4 ) {
			$thumbs .= lmz_img( $p->get_image_id(), '64px', array(), 'thumbnail' );
		}
	}
	$modal   = lmz( 'acc_modal' );
	$actions = '';
	foreach ( wc_get_account_orders_actions( $o ) as $key => $a ) {
		if ( 'view' === $key && $modal ) {
			continue;
		}
		$actions .= '<a class="btn-text ' . esc_attr( $key ) . '" href="' . esc_url( $a['url'] ) . '">' . esc_html( $a['name'] ) . '</a>';
	}
	$date = $o->get_date_created() ? lmz_jdate( $o->get_date_created()->getOffsetTimestamp() ) : '';
	return '<article class="order-card"><div class="oc-top"><b>سفارش #' . esc_html( lmz_fa( $o->get_order_number() ) ) . '</b><span class="chip ' . esc_attr( lmz_status_class( $o ) ) . '">' . esc_html( wc_get_order_status_name( $o->get_status() ) ) . '</span></div>'
		. '<div class="oc-meta"><span>' . esc_html( $date ) . '</span><span>' . wp_kses_post( $o->get_formatted_order_total() ) . '</span></div><div class="oc-thumbs">' . $thumbs . '</div>'
		. '<div class="oc-actions">' . ( $modal ? '<button class="btn btn-outline" type="button" data-modal-open="order-' . $o->get_id() . '">نمایش جزئیات</button>' : '' ) . $actions . '</div></article>';
}

/**
 * Order details modal: items, totals, payment, address, tracking code.
 *
 * @param WC_Order $o Order.
 * @return string
 */
function lmz_order_modal( $o ) {
	$rows = '';
	foreach ( $o->get_items() as $item ) {
		$p    = $item->get_product();
		$qty  = max( 1, $item->get_quantity() );
		$sub  = (float) $item->get_subtotal();
		$tot  = (float) $item->get_total();
		$save = '';
		if ( $p && (float) $p->get_regular_price() * $qty > $sub ) {
			$save = '<small class="save">تخفیف محصول: ' . lmz_money( (float) $p->get_regular_price() * $qty - $sub ) . '</small>';
		}
		$rows .= '<div class="om-item">' . ( $p ? lmz_img( $p->get_image_id(), '64px', array(), 'thumbnail' ) : '' ) . '<div><b>' . esc_html( $item->get_name() ) . '</b><small>' . lmz_fa( $qty ) . ' عدد × ' . lmz_money( $sub / $qty ) . '</small>' . $save . '</div><span>' . lmz_money( $tot ) . '</span></div>';
	}
	$totals = '';
	foreach ( $o->get_order_item_totals() as $key => $t ) {
		$cls     = 'order_total' === $key ? ' total' : ( ( false !== strpos( $key, 'discount' ) || false !== strpos( $key, 'fee' ) ) ? ' save' : '' );
		$totals .= '<div class="om-row' . $cls . '"><span>' . esc_html( rtrim( wp_strip_all_tags( $t['label'] ), ':' ) ) . '</span><span>' . wp_kses_post( $t['value'] ) . '</span></div>';
	}
	$addr  = $o->get_formatted_shipping_address() ? $o->get_formatted_shipping_address() : $o->get_formatted_billing_address();
	$phone = $o->get_billing_phone();
	$track = (string) $o->get_meta( lmz( 'acc_track_meta' ) );
	$date  = $o->get_date_created() ? lmz_jdate( $o->get_date_created()->getOffsetTimestamp() ) : '';
	return '<div class="modal" id="order-' . $o->get_id() . '" data-modal role="dialog" aria-modal="true" aria-label="جزئیات سفارش ' . esc_attr( $o->get_order_number() ) . '"><div class="modal-box">'
		. '<button class="icon-btn modal-x" type="button" data-modal-close aria-label="بستن">' . lmz_icon( 'close' ) . '</button>'
		. '<header class="om-head"><div><h3>سفارش #' . esc_html( lmz_fa( $o->get_order_number() ) ) . '</h3><small>ثبت‌شده در ' . esc_html( $date ) . '</small></div><span class="chip ' . esc_attr( lmz_status_class( $o ) ) . '">' . esc_html( wc_get_order_status_name( $o->get_status() ) ) . '</span></header>'
		. '<div class="om-grid"><section><h4>محصولات</h4>' . $rows . '</section><section><h4>خلاصه پرداخت</h4>' . $totals
		. '<h4 style="margin-top:20px">آدرس تحویل</h4><p class="om-addr">' . wp_kses_post( $addr ) . ( $phone ? '<br>' . esc_html( lmz_fa( $phone ) ) : '' ) . '</p>'
		. ( $track ? '<p class="om-track">کد رهگیری پست: <b dir="ltr">' . esc_html( lmz_fa( $track ) ) . '</b></p>' : '<p class="om-track muted">کد رهگیری پس از ارسال پیامک می‌شود.</p>' )
		. ( $o->get_customer_note() ? '<p class="om-note"><b>یادداشت شما:</b> ' . esc_html( $o->get_customer_note() ) . '</p>' : '' )
		. '<p><a class="btn-text" href="' . esc_url( $o->get_view_order_url() ) . '">صفحه کامل سفارش ←</a></p></section></div></div></div>';
}

/* ---------------------------------------------------------------- misc */

add_filter( 'woocommerce_output_related_products_args', function ( $a ) { $a['posts_per_page'] = 4; $a['columns'] = 4; return $a; } );
add_filter( 'woocommerce_product_review_comment_form_args', function ( $a ) { $a['class_submit'] = 'btn'; return $a; } );

add_filter( 'woocommerce_form_field_args', 'lmz_field_args', 10, 3 );

/**
 * Mark required checkout fields as required for the theme's Persian validation.
 *
 * @param array  $args  Field args.
 * @param string $key   Key.
 * @param mixed  $value Value.
 * @return array
 */
function lmz_field_args( $args, $key, $value ) {
	if ( ! empty( $args['required'] ) ) {
		$args['custom_attributes']['data-required'] = '1';
	}
	if ( 'billing_phone' === $key ) {
		$args['custom_attributes']['data-phone'] = '1';
	}
	return $args;
}

/* ---------------------------------------------------------------- price format: 1.290.000 toman with Persian digits */

add_filter( 'wc_get_price_thousand_separator', function () { return '.'; } );
add_filter( 'wc_get_price_decimal_separator', function () { return '/'; } );
add_filter( 'wc_get_price_decimals', function () { return 0; } );
add_filter( 'woocommerce_price_format', function () { return '%2$s&nbsp;%1$s'; } );
add_filter( 'wc_price', 'lmz_fa_html' );

/**
 * Persian digits in the text of an HTML fragment (tags and entities untouched).
 *
 * @param string $html Markup.
 * @return string
 */
function lmz_fa_html( $html ) {
	$parts = preg_split( '/(<[^>]*>|&#?[a-z0-9]+;)/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $i => $part ) {
		if ( '' !== $part && '<' !== $part[0] && '&' !== $part[0] ) {
			$parts[ $i ] = lmz_fa( $part );
		}
	}
	return implode( '', $parts );
}

add_filter( 'render_block', 'lmz_classic_cart_blocks', 10, 2 );

/**
 * Render the cart and checkout blocks as the classic shortcodes, so the theme's hooks
 * (free shipping bar, gift offer, Persian validation) run there too.
 *
 * @param string $html  Block HTML.
 * @param array  $block Block.
 * @return string
 */
function lmz_classic_cart_blocks( $html, $block ) {
	if ( ! lmz( 'classic_cart' ) || is_admin() ) {
		return $html;
	}
	if ( 'woocommerce/cart' === $block['blockName'] ) {
		return do_shortcode( '[woocommerce_cart]' );
	}
	if ( 'woocommerce/checkout' === $block['blockName'] ) {
		return do_shortcode( '[woocommerce_checkout]' );
	}
	return $html;
}
