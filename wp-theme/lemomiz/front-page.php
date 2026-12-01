<?php
/**
 * Home page: every section comes from Customizer > Lemomiz settings > Home page.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();
$lmz_wc = function_exists( 'wc_get_product' );

/* hero */
$lmz_pill = lmz( 'home_hero_pill' ) ? lmz( 'home_hero_pill' ) : ( lmz( 'fest_on' ) ? lmz( 'fest_name' ) . '، فقط ' . lmz( 'fest_ends_text' ) : '' );
?>
<section class="hero2"><img src="<?php echo esc_url( lmz( 'home_hero_img' ) ); ?>" alt="<?php echo esc_attr( lmz( 'home_hero_title' ) ); ?>">
	<div class="in"><?php if ( $lmz_pill ) : ?><span class="pill"><?php echo esc_html( $lmz_pill ); ?></span><?php endif; ?>
	<h1><?php echo esc_html( lmz( 'home_hero_title' ) ); ?></h1><p><?php echo esc_html( lmz( 'home_hero_text' ) ); ?></p>
	<?php if ( lmz( 'home_hero_btn' ) ) : ?><a class="btn-red" href="<?php echo esc_url( lmz( 'home_hero_url' ) ? lmz( 'home_hero_url' ) : lmz_fest_url() ); ?>"><?php echo esc_html( lmz( 'home_hero_btn' ) ); ?></a><?php endif; ?></div>
</section>
<?php
if ( lmz( 'home_logos_on' ) ) {
	echo lmz_logos_strip(); // phpcs:ignore
}

/* gift packs */
if ( $lmz_wc && lmz( 'home_packs_on' ) ) {
	$lmz_packs = '';
	foreach ( lmz_rows( 'home_packs', 4 ) as $r ) {
		$p = lmz_product( $r[0] );
		if ( ! $p ) {
			continue;
		}
		$url  = $p->get_permalink();
		$pct  = lmz_discount( $p );
		$rib  = $r[3] ? '<span class="ribbon">' . esc_html( $r[3] ) . '</span>' : ( $pct ? '<span class="pc-badge save-badge">' . lmz_fa( $pct ) . '٪ تخفیف</span>' : '' );
		$lmz_packs .= '<div class="feat"><a class="ph" href="' . esc_url( $url ) . '">' . $rib . lmz_img( $p->get_image_id(), '(max-width:900px) 90vw, 33vw', array( 'alt' => $p->get_name() ), 'woocommerce_single' ) . '</a>'
			. '<h3><a href="' . esc_url( $url ) . '">' . esc_html( $r[1] ? $r[1] : $p->get_name() ) . '</a></h3><p>' . esc_html( $r[2] ) . '</p><a class="pc-price" href="' . esc_url( $url ) . '">' . lmz_card_price( $p ) . '<span class="arr">←</span></a></div>';
	}
	if ( $lmz_packs ) {
		echo '<section class="sec"><div class="container">' . lmz_sec_title( lmz( 'home_packs_title' ), lmz( 'home_packs_sub' ) ) . '<div class="feat3">' . $lmz_packs . '</div></div></section>'; // phpcs:ignore
	}
}

/* multi-buy tiers */
if ( $lmz_wc && lmz( 'home_tiers_on' ) && function_exists( 'lmz_tier_map' ) && lmz_tier_map() ) {
	get_template_part( 'template-parts/home-tiers' );
}

/* categories */
if ( lmz( 'home_cats_on' ) ) {
	$lmz_cats = '';
	foreach ( lmz_list( 'home_cats' ) as $slug ) {
		$t = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $t ) {
			continue;
		}
		$th        = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
		$lmz_cats .= '<a class="cat7" href="' . esc_url( get_term_link( $t ) ) . '"><span class="ph">' . lmz_img( $th, '(max-width:600px) 30vw, 12vw', array( 'alt' => $t->name ), 'woocommerce_thumbnail' ) . '</span><b>' . esc_html( $t->name ) . '</b><small>' . lmz_fa( $t->count ) . ' محصول</small></a>';
	}
	if ( $lmz_cats ) {
		echo '<section class="sec sand"><div class="container">' . lmz_sec_title( lmz( 'home_cats_title' ) ) . '<div class="cat-row7">' . $lmz_cats . '</div></div></section>'; // phpcs:ignore
	}
}

/* best sellers */
if ( $lmz_wc && lmz( 'home_best_on' ) ) {
	$lmz_n    = max( 1, (int) lmz( 'home_best_count' ) );
	$lmz_best = lmz_list( 'home_best' ) ? lmz_products( lmz_list( 'home_best' ) ) : array_filter( array_map( 'wc_get_product', wc_get_products( array( 'limit' => $lmz_n, 'orderby' => 'popularity', 'status' => 'publish', 'return' => 'ids' ) ) ) );
	$lmz_best = array_slice( array_values( array_filter( $lmz_best, function ( $p ) { return $p->is_in_stock(); } ) ), 0, $lmz_n );
	if ( $lmz_best ) {
		$lmz_rows = '';
		foreach ( $lmz_best as $i => $p ) {
			$lmz_rows .= lmz_card_row( $p, $i < (int) lmz( 'home_best_badge' ) ? 'best' : '' );
		}
		echo '<section class="sec"><div class="container">' . lmz_sec_title( lmz( 'home_best_title' ), lmz( 'home_best_sub' ) ) . '<div class="rc-grid">' . $lmz_rows . '</div>'
			. '<p class="center sec-cta"><a class="btn wide" href="' . esc_url( lmz_shop_url() ) . '">مشاهده همه محصولات ←</a></p></div></section>'; // phpcs:ignore
	}
}

/* mid banner */
if ( lmz( 'home_banner_on' ) ) {
	echo '<section class="hero2 short"><img src="' . esc_url( lmz( 'home_banner_img' ) ) . '" alt="" loading="lazy"><div class="in"><h2>' . esc_html( lmz( 'home_banner_h' ) ) . '</h2><p>' . esc_html( lmz( 'home_banner_text' ) ) . '</p>'
		. ( lmz( 'home_banner_btn' ) ? '<a class="btn" href="' . esc_url( lmz_link( lmz( 'home_banner_url' ) ) ) . '">' . esc_html( lmz( 'home_banner_btn' ) ) . '</a>' : '' ) . '</div></section>';
}

if ( lmz( 'home_quotes_on' ) ) {
	echo lmz_quotes_block(); // phpcs:ignore
}
if ( lmz( 'home_story_on' ) ) {
	echo lmz_story_band(); // phpcs:ignore
}

/* new arrivals */
if ( $lmz_wc && lmz( 'home_new_on' ) ) {
	$lmz_new = array_filter( array_map( 'wc_get_product', wc_get_products( array( 'limit' => max( 1, (int) lmz( 'home_new_count' ) ), 'orderby' => 'date', 'order' => 'DESC', 'status' => 'publish', 'type' => array( 'simple', 'variable' ), 'return' => 'ids' ) ) ) );
	usort( $lmz_new, function ( $a, $b ) { return (int) $b->is_in_stock() - (int) $a->is_in_stock(); } );
	if ( $lmz_new ) {
		$lmz_items = array();
		foreach ( $lmz_new as $p ) {
			$lmz_items[] = lmz_card_row( $p, 'new' );
		}
		echo '<section class="sec"><div class="container">' . lmz_sec_title( lmz( 'home_new_title' ), lmz( 'home_new_sub' ) ) . '</div>' . lmz_slider( $lmz_items, 'sl-new', lmz( 'home_new_title' ) )
			. '<div class="container"><p class="center sec-cta"><a class="btn wide" href="' . esc_url( add_query_arg( 'orderby', 'date', lmz_shop_url() ) ) . '">مشاهده همه تازه‌ها ←</a></p></div></section>'; // phpcs:ignore
	}
}

/* founder note */
if ( lmz( 'home_note_on' ) ) {
	$lmz_paras = '';
	foreach ( preg_split( '/\n\s*\n/', (string) lmz( 'home_note_text' ) ) as $para ) {
		if ( trim( $para ) ) {
			$lmz_paras .= '<p>' . esc_html( trim( $para ) ) . '</p>';
		}
	}
	echo '<section class="sec sand"><div class="container note"><div class="ph"><img src="' . esc_url( lmz( 'home_note_img' ) ) . '" alt="" loading="lazy"></div><div><span class="eyebrow-plain">' . esc_html( lmz( 'home_note_eyebrow' ) ) . '</span><h2>' . esc_html( lmz( 'home_note_h' ) ) . '</h2>'
		. $lmz_paras . '<p class="sign">' . esc_html( lmz( 'home_note_sign' ) ) . '<small>' . esc_html( lmz( 'home_note_role' ) ) . '</small></p>'
		. ( lmz( 'home_note_btn' ) ? '<a class="btn-sage" href="' . esc_url( lmz_link( lmz( 'home_note_url' ) ) ) . '">' . esc_html( lmz( 'home_note_btn' ) ) . '</a>' : '' ) . '</div></div></section>'; // phpcs:ignore
}

/* stats */
if ( lmz( 'home_stats_on' ) ) {
	$lmz_stats = '';
	foreach ( lmz_rows( 'home_stats', 3 ) as $r ) {
		$lmz_stats .= '<div>' . lmz_icon( $r[0] ) . '<b>' . esc_html( $r[1] ) . '</b><p>' . esc_html( $r[2] ) . '</p></div>';
	}
	echo '<section class="sec stats-sec"><div class="container stats">' . $lmz_stats . '</div></section>'; // phpcs:ignore
}

/* Organization + WebSite schema */
$lmz_same = array_values( array_filter( array( lmz( 'soc_instagram' ), lmz( 'soc_linkedin' ), lmz( 'soc_pinterest' ), lmz( 'soc_telegram' ), lmz( 'soc_youtube' ) ) ) );
$lmz_ld   = array(
	'@context' => 'https://schema.org',
	'@graph'   => array(
		array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'sameAs' => $lmz_same, 'contactPoint' => array( '@type' => 'ContactPoint', 'telephone' => lmz( 'ch_phone_raw' ), 'contactType' => 'customer service', 'areaServed' => 'IR' ) ),
		array( '@type' => 'WebSite', 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'inLanguage' => 'fa-IR', 'potentialAction' => array( '@type' => 'SearchAction', 'target' => home_url( '/?s={search_term_string}&post_type=product' ), 'query-input' => 'required name=search_term_string' ) ),
	),
);
echo '<script type="application/ld+json">' . wp_json_encode( $lmz_ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';

get_footer();
