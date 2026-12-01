<?php
/**
 * Journal article with table of contents, related posts and picks.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	$lmz_cats    = get_the_category();
	$lmz_content = apply_filters( 'the_content', get_the_content() );
	preg_match_all( '/<h2[^>]*id="([^"]+)"[^>]*>(.*?)<\/h2>/su', $lmz_content, $lmz_toc, PREG_SET_ORDER );
	$lmz_words = count( preg_split( '/\s+/u', wp_strip_all_tags( get_the_content() ), -1, PREG_SPLIT_NO_EMPTY ) );
	$lmz_blog  = (int) get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
	$lmz_url   = rawurlencode( get_permalink() );
	?>
	<div class="container"><?php echo lmz_crumbs( array( array( 'خانه', home_url( '/' ) ), array( 'مجله لمومیز', $lmz_blog ), array( get_the_title(), '' ) ) ); // phpcs:ignore ?></div>
	<header class="ahead container"><span class="eyebrow"><?php echo esc_html( implode( '، ', wp_list_pluck( $lmz_cats, 'name' ) ) ); ?></span><h1><?php the_title(); ?></h1>
		<div class="meta"><span>نویسنده: <?php the_author(); ?></span><time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( lmz_jdate( get_post_time( 'U' ) ) ); ?></time><span><?php echo esc_html( lmz_fa( max( 1, (int) round( $lmz_words / 200 ) ) ) ); ?> دقیقه مطالعه</span></div></header>
	<?php if ( has_post_thumbnail() ) : ?><div class="acover"><?php the_post_thumbnail( 'full' ); ?></div><?php endif; ?>
	<div class="abody"><article class="entry"><?php echo $lmz_content; // phpcs:ignore ?>
		<div class="share"><?php echo lmz_icon( 'share' ); // phpcs:ignore ?> اشتراک‌گذاری: <a href="https://t.me/share/url?url=<?php echo esc_attr( $lmz_url ); ?>" target="_blank" rel="noopener" aria-label="تلگرام"><?php echo lmz_icon( 'telegram' ); // phpcs:ignore ?></a><a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo esc_attr( $lmz_url ); ?>" target="_blank" rel="noopener" aria-label="لینکدین"><?php echo lmz_icon( 'linkedin' ); // phpcs:ignore ?></a></div>
		<div class="post-nav">
			<?php
			$lmz_prev = get_previous_post();
			$lmz_next = get_next_post();
			echo $lmz_prev ? '<a href="' . esc_url( get_permalink( $lmz_prev ) ) . '"><small>نوشته قبلی</small><div><b>' . esc_html( get_the_title( $lmz_prev ) ) . '</b></div></a>' : '<span></span>';
			echo $lmz_next ? '<a class="next" href="' . esc_url( get_permalink( $lmz_next ) ) . '"><small>نوشته بعدی</small><div><b>' . esc_html( get_the_title( $lmz_next ) ) . '</b></div></a>' : '<span></span>';
			?>
		</div>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</article>
	<?php
	if ( count( $lmz_toc ) > 1 ) {
		echo '<aside class="toc" aria-label="فهرست مطالب"><b>فهرست مطالب</b><ol>';
		foreach ( $lmz_toc as $t ) {
			echo '<li><a href="#' . esc_attr( $t[1] ) . '">' . esc_html( wp_strip_all_tags( $t[2] ) ) . '</a></li>';
		}
		echo '</ol></aside>';
	}
	?>
	</div>
	<?php
	if ( function_exists( 'wc_get_product' ) ) {
		$lmz_picks = lmz_products( lmz_list( 'mega_products' ) );
		if ( $lmz_picks ) {
			echo '<section class="sec sand"><div class="container">' . lmz_sec_title( 'برگزیده‌های لمومیز', 'برای میزی آرام، دقیق و درخور ایده‌های شما' ) . lmz_grid( $lmz_picks, 3 ) . '</div></section>'; // phpcs:ignore
		}
	}
	$lmz_rel = get_posts( array( 'numberposts' => 3, 'post__not_in' => array( get_the_ID() ), 'category__in' => wp_list_pluck( $lmz_cats, 'term_id' ) ) );
	if ( $lmz_rel ) {
		echo '<section class="sec"><div class="container">' . lmz_sec_title( 'نوشته‌های مرتبط' ) . '<div class="jgrid">';
		foreach ( $lmz_rel as $r ) {
			echo lmz_post_card( $r ); // phpcs:ignore
		}
		echo '</div></div></section>';
	}
endwhile;
get_footer();
