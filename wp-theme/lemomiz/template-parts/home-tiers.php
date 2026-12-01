<?php
/**
 * Home: "same for the whole team" multi-buy block. Quantity tabs reprice every card
 * with the tiers from Customizer > Lemomiz settings > Multi-buy discount.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

$lmz_map  = lmz_tier_map();
$lmz_last = max( array_keys( $lmz_map ) );
$lmz_cards = '';

$lmz_bundle = lmz_product( lmz( 'tiers_bundle' ) );
if ( $lmz_bundle ) {
	list( $bp, $br ) = lmz_pinfo( $lmz_bundle );
	$lmz_cards .= '<a class="tier-card" href="' . esc_url( $lmz_bundle->get_permalink() ) . '"><span class="ph">' . lmz_img( $lmz_bundle->get_image_id(), '(max-width:600px) 60vw, 16vw', array( 'alt' => $lmz_bundle->get_name() ) )
		. ( $br > $bp ? '<span class="save-badge">' . lmz_fa( lmz_discount( $lmz_bundle ) ) . '٪ تخفیف</span>' : '' ) . '</span><b>' . esc_html( $lmz_bundle->get_name() ) . '</b><small>همه‌چیز برای یک میز کامل</small>'
		. '<span class="tier-pill">' . ( $br > $bp ? '<del>' . lmz_num( lmz_toman( $br ) ) . '</del>' : '' ) . '<span>' . lmz_money( $bp ) . '</span><span class="arr" aria-hidden="true">←</span></span></a>';
}

foreach ( lmz_products( lmz_list( 'tiers_products' ) ) as $p ) {
	list( , $reg ) = lmz_pinfo( $p );
	$data          = array();
	foreach ( $lmz_map as $q => $pct ) {
		$unit       = lmz_thousand( $reg * ( 1 - $pct / 100 ) );
		$data[ $q ] = array(
			'sub' => lmz_fa( $q ) . ' عدد · هر عدد ' . lmz_num( lmz_toman( $unit ) ) . ' تومان',
			'now' => lmz_money( $unit * $q ),
			'reg' => lmz_num( lmz_toman( $reg * $q ) ),
			'pct' => lmz_fa( round( $pct ) ) . '٪ تخفیف',
		);
	}
	$first      = $data[ $lmz_last ];
	$lmz_cards .= '<a class="tier-card" href="' . esc_url( $p->get_permalink() ) . '" data-tiers="' . esc_attr( wp_json_encode( $data, JSON_UNESCAPED_UNICODE ) ) . '">'
		. '<span class="ph">' . lmz_img( $p->get_image_id(), '(max-width:600px) 60vw, 16vw', array( 'alt' => $p->get_name() ) ) . '<span class="save-badge" data-t-pct>' . esc_html( $first['pct'] ) . '</span></span>'
		. '<b>' . esc_html( $p->get_name() ) . '</b><small data-t-sub>' . esc_html( $first['sub'] ) . '</small>'
		. '<span class="tier-pill"><del data-t-reg>' . esc_html( $first['reg'] ) . '</del><span data-t-now>' . esc_html( $first['now'] ) . '</span><span class="arr" aria-hidden="true">←</span></span></a>';
}

$lmz_tabs = '';
foreach ( $lmz_map as $q => $pct ) {
	$on        = $q === $lmz_last;
	$lmz_tabs .= '<button type="button" class="' . ( $on ? 'active' : '' ) . '" data-tier="' . (int) $q . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '">' . lmz_fa( $q ) . ' عدد<small>' . lmz_fa( round( $pct ) ) . '٪ تخفیف</small></button>';
}
?>
<section class="sec forest tiers"><div class="container center">
	<span class="save-badge"><?php echo esc_html( ( lmz( 'fest_on' ) ? lmz( 'fest_name' ) . ' · ' : '' ) . lmz( 'tiers_badge' ) ); ?></span>
	<h2 class="tiers-h"><?php echo esc_html( lmz( 'tiers_title' ) ); ?></h2><p class="tiers-sub"><?php echo esc_html( lmz( 'tiers_sub' ) ); ?></p>
	<div class="tier-tabs" role="group" aria-label="تعداد سفارش"><?php echo $lmz_tabs; // phpcs:ignore ?></div>
	<div class="tier-row"><?php echo $lmz_cards; // phpcs:ignore ?></div>
	<?php if ( lmz( 'tiers_note' ) ) : ?><p class="tiers-note"><?php echo esc_html( lmz( 'tiers_note' ) ); ?></p><?php endif; ?>
</div></section>
