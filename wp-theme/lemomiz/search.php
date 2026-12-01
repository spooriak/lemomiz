<?php
/**
 * Search results (posts; product searches use the shop template).
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();
$lmz_title = is_home() ? 'مجله لمومیز' : wp_strip_all_tags( get_the_archive_title() );
if ( is_search() ) {
	$lmz_title = 'نتایج جستجو: ' . get_search_query();
}
$lmz_blog = (int) get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
?>
<div class="container">
	<?php echo lmz_crumbs( array( array( 'خانه', home_url( '/' ) ), array( $lmz_title, '' ) ) ); // phpcs:ignore ?>
	<header class="phead stack"><h1><?php echo esc_html( $lmz_title ); ?></h1><?php if ( is_home() ) : ?><p>یادداشت‌هایی درباره چیدمان، تمرکز و کیفیت کار؛ از انتخاب دسک پد تا رشد حرفه‌ای.</p><?php elseif ( get_the_archive_description() ) : ?><div><?php echo wp_kses_post( get_the_archive_description() ); ?></div><?php endif; ?></header>
	<?php
	$lmz_cats = get_categories( array( 'hide_empty' => true ) );
	if ( $lmz_cats && ! is_search() ) {
		echo '<ul class="chips"><li><a class="' . ( is_home() ? 'active' : '' ) . '" href="' . esc_url( $lmz_blog ) . '">همه</a></li>';
		foreach ( $lmz_cats as $c ) {
			echo '<li><a class="' . ( is_category( $c->term_id ) ? 'active' : '' ) . '" href="' . esc_url( get_category_link( $c ) ) . '">' . esc_html( $c->name ) . '</a></li>';
		}
		echo '</ul>';
	}
	if ( have_posts() ) {
		$i = 0;
		echo '<div class="jgrid">';
		while ( have_posts() ) {
			the_post();
			if ( 0 === $i && ! is_paged() && is_home() ) {
				echo '</div>' . lmz_post_card( get_post(), 'h2', true ) . '<div class="jgrid">'; // phpcs:ignore
			} else {
				echo lmz_post_card( get_post(), 'h2' ); // phpcs:ignore
			}
			$i++;
		}
		echo '</div>';
		the_posts_pagination( array( 'prev_text' => 'قبلی', 'next_text' => 'بعدی' ) );
	} else {
		echo '<div class="empty-state"><p>نوشته‌ای پیدا نشد.</p></div>';
	}
	?>
</div><div style="height:72px"></div>
<?php
get_footer();
