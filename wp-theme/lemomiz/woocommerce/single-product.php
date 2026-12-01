<?php
/**
 * Product page in the ugmonk layout: gallery, summary with colour / size / quantity cards,
 * description, add-ons, principles, reviews and complete sets.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$p = wc_get_product( get_the_ID() );
	if ( ! $p ) {
		continue;
	}
	list( $lmz_colors, $lmz_sizes, $lmz_map, $lmz_members ) = lmz_variant_model( $p );
	$lmz_simple  = $p->is_type( 'simple' );
	list( $lmz_price, $lmz_reg ) = lmz_pinfo( $p );
	$lmz_stock   = $p->is_in_stock();
	$lmz_name    = $p->get_name();
	$lmz_parts   = max( 1, (int) lmz( 'pdp_inst_parts' ) );

	if ( isset( WC()->structured_data ) ) {
		WC()->structured_data->generate_product_data( $p );
	}
	wp_add_inline_script( 'lmz', 'window.LMZ_PRODUCTS=' . wp_json_encode( lmz_pdp_catalog( $lmz_members ), JSON_UNESCAPED_UNICODE ) . ';', 'before' );

	/* gallery: photos plus an optional video in second place */
	$lmz_ids   = array_values( array_filter( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ) ) );
	$lmz_media = array();
	foreach ( $lmz_ids as $lmz_aid ) {
		$lmz_media[] = array( 'img', wp_get_attachment_image_url( $lmz_aid, 'woocommerce_single' ), wp_get_attachment_image_url( $lmz_aid, 'woocommerce_gallery_thumbnail' ) );
	}
	if ( ! $lmz_media ) {
		$lmz_media[] = array( 'img', wc_placeholder_img_src( 'woocommerce_single' ), wc_placeholder_img_src() );
	}
	$lmz_video = get_post_meta( $p->get_id(), 'lmz_video', true );
	$lmz_video = $lmz_video ? $lmz_video : lmz( 'pdp_video' );
	if ( $lmz_video ) {
		array_splice( $lmz_media, min( 1, count( $lmz_media ) ), 0, array( array( 'video', $lmz_video, $lmz_media[0][2] ) ) );
	}
	$lmz_slides = '';
	$lmz_thumbs = '';
	foreach ( $lmz_media as $i => $m ) {
		if ( 'img' === $m[0] ) {
			$lmz_slides .= '<div class="pg-slide"><img src="' . esc_url( $m[1] ) . '" alt="' . esc_attr( $lmz_name . '، تصویر ' . lmz_fa( $i + 1 ) ) . '"' . ( $i ? ' loading="lazy"' : '' ) . '></div>';
		} else {
			$lmz_slides .= '<div class="pg-slide" data-video><video src="' . esc_url( $m[1] ) . '" poster="' . esc_url( $lmz_media[0][1] ) . '" muted loop playsinline preload="none"></video></div>';
		}
		$lmz_thumbs .= '<button type="button" class="' . ( 0 === $i ? 'active' : '' ) . '" data-slide="' . $i . '" aria-label="' . ( 'video' === $m[0] ? 'ویدیو' : 'تصویر ' . lmz_fa( $i + 1 ) ) . '"><img src="' . esc_url( $m[2] ) . '" alt="">' . ( 'video' === $m[0] ? '<span class="play">' . lmz_icon( 'play' ) . '</span>' : '' ) . '</button>';
	}
	$lmz_pct  = lmz_discount( $p );
	$lmz_flag = $lmz_pct && $lmz_stock ? '<span class="pg-flag save-badge">' . lmz_fa( $lmz_pct ) . '٪ تخفیف</span>' : '';

	/* specs table */
	$lmz_specs = '';
	if ( lmz_dims( $p ) ) {
		$lmz_specs .= '<tr><th>ابعاد</th><td>' . esc_html( lmz_dims( $p ) ) . '</td></tr>';
	}
	foreach ( $p->get_attributes() as $lmz_attr ) {
		if ( ! $lmz_attr->get_visible() ) {
			continue;
		}
		$lmz_vals = $lmz_attr->is_taxonomy() ? wc_get_product_terms( $p->get_id(), $lmz_attr->get_name(), array( 'fields' => 'names' ) ) : $lmz_attr->get_options();
		$lmz_specs .= '<tr><th>' . esc_html( wc_attribute_label( $lmz_attr->get_name(), $p ) ) . '</th><td>' . esc_html( implode( '، ', $lmz_vals ) ) . '</td></tr>';
	}
	if ( $p->has_weight() ) {
		$lmz_specs .= '<tr><th>وزن</th><td>' . esc_html( lmz_fa( wc_format_weight( $p->get_weight() ) ) ) . '</td></tr>';
	}
	if ( $p->get_sku() ) {
		$lmz_specs .= '<tr><th>شناسه محصول</th><td dir="ltr" style="text-align:right">' . esc_html( $p->get_sku() ) . '</td></tr>';
	}
	$lmz_why = $p->get_short_description() ? wc_format_content( $p->get_short_description() ) : '<p>' . esc_html( lmz( 'pdp_why' ) ) . '</p>';

	/* family map for colour x size switching */
	$lmz_fam = $lmz_map ? " data-family='" . esc_attr( wp_json_encode( $lmz_map ) ) . "'" : '';
	$lmz_rc  = $p->get_review_count();
	?>
	<div class="container">
		<?php
		do_action( 'woocommerce_before_single_product' );
		lmz_wc_crumbs();
		?>
		<div class="pdp">
			<div class="pg" data-gallery><div class="pg-thumbs"><?php echo $lmz_thumbs; // phpcs:ignore ?></div>
				<div><div class="pg-stage"><?php echo $lmz_flag; // phpcs:ignore ?><div class="pg-track"><?php echo $lmz_slides; // phpcs:ignore ?></div>
					<button class="pg-arrow prev" type="button" data-pg="-1" aria-label="قبلی"><?php echo lmz_icon( 'arrow-r' ); // phpcs:ignore ?></button><button class="pg-arrow next" type="button" data-pg="1" aria-label="بعدی"><?php echo lmz_icon( 'arrow-l' ); // phpcs:ignore ?></button>
					<button class="pg-zoom" type="button" data-pg-zoom aria-label="بزرگ‌نمایی"><?php echo lmz_icon( 'zoom' ); // phpcs:ignore ?></button></div>
				<div class="pg-dots"><?php echo str_repeat( '<span></span>', count( $lmz_media ) ); // phpcs:ignore ?></div></div>
			</div>

			<div class="ps" data-pid="<?php echo (int) $p->get_id(); ?>"<?php echo $lmz_fam; // phpcs:ignore ?>>
				<h1 class="h-serif" data-pname><?php echo esc_html( $lmz_name ); ?></h1>
				<?php if ( $lmz_rc ) : ?>
				<div class="stars-row"><?php echo lmz_stars( (int) round( $p->get_average_rating() ) ); // phpcs:ignore ?><a href="#reviews"><?php echo esc_html( lmz_fa( $lmz_rc ) ); ?> نظر</a></div>
				<?php endif; ?>
				<div data-price-wrap><?php echo lmz_price_block( $p ); // phpcs:ignore ?></div>
				<hr>
				<?php
				echo lmz_variant_pickers( $lmz_colors, $lmz_sizes ); // phpcs:ignore
				if ( $lmz_simple ) {
					if ( $lmz_stock ) {
						echo lmz_qty_cards( $p ); // phpcs:ignore
						$lmz_label = 'افزودن به سبد خرید<span class="atc-sep" aria-hidden="true"></span>' . ( $lmz_reg > $lmz_price ? lmz_old_price( $lmz_reg ) . ' ' : '' ) . '<span data-atc-price>' . lmz_money( $lmz_price ) . '</span>';
						echo '<button class="atc atc-main" type="button" data-atc="' . (int) $p->get_id() . '">' . $lmz_label . '</button>'; // phpcs:ignore
					} else {
						echo '<button class="atc atc-main" type="button" data-atc="' . (int) $p->get_id() . '" data-notify>اطلاع از موجود شدن</button>';
					}
				} else {
					echo '<div class="wc-form">';
					woocommerce_template_single_add_to_cart();
					echo '</div>';
				}
				if ( $lmz_stock && $lmz_reg > $lmz_price && lmz( 'fest_on' ) ) {
					echo '<p class="atc-note">قیمت ویژه ' . esc_html( lmz( 'fest_name' ) . ' ' . lmz( 'fest_ends_text' ) ) . '</p>';
				}
				if ( $lmz_stock && lmz( 'pdp_inst_on' ) && $lmz_price > 0 ) {
					$lmz_inst = str_replace( '{amount}', '<b data-inst>' . lmz_money( $lmz_price / $lmz_parts ) . '</b>', esc_html( lmz( 'pdp_inst_text' ) ) );
					echo '<p class="inst-line">' . lmz_clover() . ( lmz( 'pdp_inst_logo' ) ? '<img src="' . esc_url( lmz( 'pdp_inst_logo' ) ) . '" alt="">' : '' ) . '<span>' . $lmz_inst . '</span></p>'; // phpcs:ignore
				}
				$lmz_trust = '';
				foreach ( lmz_rows( 'pdp_trust', 2 ) as $r ) {
					$lmz_trust .= '<div>' . lmz_icon( $r[0] ) . esc_html( $r[1] ) . '</div>';
				}
				echo $lmz_trust ? '<div class="trust3">' . $lmz_trust . '</div>' : ''; // phpcs:ignore
				?>
				<div class="wish-line"><button type="button" data-wish="<?php echo (int) $p->get_id(); ?>"><?php echo lmz_icon( 'heart' ); // phpcs:ignore ?> افزودن به علاقه‌مندی‌ها</button><button type="button" data-share><?php echo lmz_icon( 'share' ); // phpcs:ignore ?> اشتراک‌گذاری</button></div>
				<div class="acc">
					<details open><summary>چرا دوستش خواهید داشت</summary><div class="body"><?php echo wp_kses_post( $lmz_why ); ?></div></details>
					<?php if ( $lmz_specs ) : ?>
					<details><summary>مشخصات و ابعاد</summary><div class="body"><table><?php echo $lmz_specs; // phpcs:ignore ?></table></div></details>
					<?php endif; ?>
					<details><summary>ارسال و مرجوعی</summary><div class="body"><ul>
						<?php
						foreach ( lmz_rows( 'pdp_ship', 1 ) as $r ) {
							echo '<li>' . esc_html( $r[0] ) . '</li>';
						}
						?>
					</ul><p><a href="<?php echo esc_url( lmz_link( 'page:terms' ) ); ?>">قوانین کامل ارسال و مرجوعی ←</a></p></div></details>
				</div>
			</div>
		</div>
	</div>

	<?php if ( get_the_content() ) : ?>
	<section class="sec pd-desc" id="description"><div class="container-narrow"><div class="sec-title sm"><h2>درباره این محصول</h2></div><div class="entry"><?php the_content(); ?></div></div></section>
	<?php endif; ?>

	<?php
	$lmz_addons  = lmz_list( 'pdp_addons' ) ? lmz_products( lmz_list( 'pdp_addons' ) ) : lmz_products( $p->get_cross_sell_ids() );
	$lmz_addons  = array_filter( $lmz_addons, function ( $x ) use ( $p ) { return $x->get_id() !== $p->get_id(); } );
	echo lmz_rail( lmz( 'pdp_addons_h' ), 'جزئیاتی که یک میز خوب را به میزی ممتاز بدل می‌کند', array_values( $lmz_addons ), 'rail-addons' ); // phpcs:ignore

	$lmz_pc = '';
	foreach ( lmz_rows( 'pdp_principles', 3 ) as $r ) {
		$lmz_pc .= '<div class="pcard"><div class="ph"><img src="' . esc_url( $r[0] ) . '" alt="" loading="lazy"></div><div class="t"><h3>' . esc_html( $r[1] ) . '</h3><p>' . esc_html( $r[2] ) . '</p></div></div>';
	}
	if ( $lmz_pc ) {
		echo '<section class="sec sand"><div class="container"><div class="sec-head"><div><h2>اصول لمومیز</h2><p>اصولی که در طراحی، ساخت و بسته‌بندی هر قطعه به آن‌ها وفاداریم.</p></div></div><div class="principles">' . $lmz_pc . '</div></div></section>'; // phpcs:ignore
	}
	echo lmz_story_band(); // phpcs:ignore
	?>

	<?php if ( comments_open() || $lmz_rc ) : ?>
	<section class="sec reviews" id="lmz-reviews"><div class="container"><h2>نظرات مشتریان</h2><?php comments_template(); ?></div></section>
	<?php endif; ?>

	<?php
	$lmz_setups = lmz_list( 'pdp_setups' ) ? lmz_products( lmz_list( 'pdp_setups' ) ) : lmz_products( $p->get_upsell_ids() );
	$lmz_setups = array_filter( $lmz_setups, function ( $x ) use ( $p ) { return $x->get_id() !== $p->get_id(); } );
	echo lmz_rail( lmz( 'pdp_setups_h' ), 'هماهنگ، آماده و درخور یک میز کار حرفه‌ای', array_values( $lmz_setups ), 'rail-setups' ); // phpcs:ignore
	$lmz_sticky_img = $lmz_media[0][2];
	?>
	<div class="sticky-atc" aria-hidden="true" data-sticky><img src="<?php echo esc_url( $lmz_sticky_img ); ?>" alt=""><div class="t"><b><?php echo esc_html( $lmz_name ); ?></b><span data-sticky-price><?php echo $lmz_reg > $lmz_price ? lmz_old_price( $lmz_reg ) . ' <span class="now">' . lmz_money( $lmz_price ) . '</span>' : lmz_money( $lmz_price ); // phpcs:ignore ?></span></div>
		<button class="atc" type="button" data-atc-proxy<?php echo $lmz_stock ? '' : ' disabled'; ?>><?php echo $lmz_stock ? 'افزودن به سبد خرید' : 'ناموجود'; ?></button></div>
	<?php if ( lmz( 'pdp_offer_on' ) ) : ?>
	<div class="offer" data-offer role="dialog" aria-modal="true" aria-label="پیشنهاد ویژه"><div class="box"><div class="ph"><img src="<?php echo esc_url( lmz( 'pdp_offer_img' ) ); ?>" alt=""></div>
		<div class="c"><h3><?php echo esc_html( lmz( 'pdp_offer_h' ) ); ?></h3><p><?php echo esc_html( lmz( 'pdp_offer_text' ) ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-offer-form><?php echo lmz_form_fields( 'newsletter' ); // phpcs:ignore ?><label class="sr-only" for="offer-m">شماره موبایل</label><input id="offer-m" name="mobile" type="tel" inputmode="numeric" placeholder="۰۹۱۲۰۰۰۰۰۰۰" required><button class="atc" style="margin-top:10px">ارسال کد تخفیف</button></form>
		<button class="no" type="button" data-offer-close>نه، ممنون</button></div>
		<button class="x" type="button" data-offer-close aria-label="بستن">×</button></div></div>
	<?php endif; ?>
	<div class="lightbox" data-lb role="dialog" aria-label="نمایش تصویر"><button class="icon-btn x" type="button" data-lb-close aria-label="بستن"><?php echo lmz_icon( 'close' ); // phpcs:ignore ?></button><img alt=""></div>
	<?php
	do_action( 'woocommerce_after_single_product' );
endwhile;

get_footer();
