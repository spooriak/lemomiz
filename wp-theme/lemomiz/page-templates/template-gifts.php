<?php
/**
 * Template Name: هدایای سازمانی
 * Corporate gifts and bulk orders; content in Customizer > Lemomiz settings > Corporate gifts.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();
$lmz_sent = isset( $_GET['lmz_sent'] ) && 'gifts' === $_GET['lmz_sent']; // phpcs:ignore WordPress.Security.NonceVerification
?>
<section class="hero2 short"><img src="<?php echo esc_url( lmz( 'gifts_hero_img' ) ); ?>" alt=""><div class="in"><?php if ( lmz( 'gifts_badge' ) ) : ?><span class="pill"><?php echo esc_html( lmz( 'gifts_badge' ) ); ?></span><?php endif; ?>
	<h1><?php echo esc_html( lmz( 'gifts_title' ) ); ?></h1><p><?php echo esc_html( lmz( 'gifts_text' ) ); ?></p>
	<a class="btn-red" href="#bulk-form">ثبت درخواست ←</a></div></section>
<div class="container"><?php echo lmz_crumbs( array( array( 'خانه', home_url( '/' ) ), array( get_the_title(), '' ) ) ); // phpcs:ignore ?></div>
<?php
echo lmz_logos_strip(); // phpcs:ignore
$lmz_steps = '';
foreach ( lmz_rows( 'gifts_steps', 2 ) as $r ) {
	$lmz_steps .= '<li><b>' . esc_html( $r[0] ) . '</b><p>' . esc_html( $r[1] ) . '</p></li>';
}
if ( $lmz_steps ) {
	echo '<section class="sec"><div class="container">' . lmz_sec_title( 'سفارش سازمانی در ' . lmz_fa( count( lmz_rows( 'gifts_steps', 2 ) ) ) . ' قدم' ) . '<ol class="steps4">' . $lmz_steps . '</ol></div></section>'; // phpcs:ignore
}
$lmz_progs = lmz_gift_programmes();
foreach ( $lmz_progs as $i => $g ) {
	$items = function_exists( 'wc_get_product' ) ? lmz_products( $g['products'] ) : array();
	echo '<section class="sec gift-prog' . ( 0 === $i % 2 ? ' sand' : '' ) . '" id="' . esc_attr( $g['anchor'] ) . '"><div class="container"><div class="gp-head"><div><span class="eyebrow-plain">' . esc_html( lmz_fa( $i + 1 ) . ' از ' . lmz_fa( count( $lmz_progs ) ) ) . '</span><h2>' . esc_html( $g['title'] ) . '</h2></div><p>' . esc_html( $g['text'] ) . '</p></div>'
		. ( $items ? lmz_grid( $items, 3 ) : '' ) . '<p class="center sec-cta"><a class="btn" href="#bulk-form">درخواست ' . esc_html( $g['title'] ) . ' ←</a></p></div></section>'; // phpcs:ignore
}
?>
<section class="sec" id="bulk-form"><div class="container"><div class="panel2" style="max-width:820px;margin:0 auto"><h2 style="font-size:24px;font-weight:500;margin-top:0">درخواست خرید سازمانی</h2>
	<?php if ( $lmz_sent ) : ?><div class="notice" id="sent">درخواست شما ثبت شد؛ کارشناس ما به‌زودی با شما تماس می‌گیرد.</div><?php endif; ?>
	<?php if ( lmz( 'gifts_form' ) ) : ?>
		<?php echo do_shortcode( lmz( 'gifts_form' ) ); ?>
	<?php else : ?>
	<form class="form-grid" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php echo lmz_form_fields( 'gifts' ); // phpcs:ignore ?>
		<div class="field"><label for="b-c">نام شرکت <span class="req">*</span></label><input id="b-c" name="company" required autocomplete="organization"></div>
		<div class="field"><label for="b-n">نام و نام خانوادگی <span class="req">*</span></label><input id="b-n" name="name" required autocomplete="name"></div>
		<div class="field"><label for="b-m">موبایل <span class="req">*</span></label><input id="b-m" name="mobile" type="tel" required data-phone="1"></div>
		<div class="field"><label for="b-q">تعداد تقریبی <span class="req">*</span></label><select id="b-q" name="qty" required><option value="">انتخاب کنید</option><option>۵۰ تا ۱۰۰</option><option>۱۰۰ تا ۳۰۰</option><option>بیش از ۳۰۰</option></select></div>
		<div class="field full"><label for="b-s">برنامه</label><select id="b-s" name="subject"><?php foreach ( $lmz_progs as $g ) { echo '<option>' . esc_html( $g['title'] ) . '</option>'; } ?><option>سایر</option></select></div>
		<div class="field full"><label for="b-t">توضیحات</label><textarea id="b-t" name="message" placeholder="محصولات مورد نظر، زمان تحویل، نیاز به لوگو و…"></textarea></div>
		<div class="full"><button class="atc" style="max-width:240px;min-height:50px">ثبت درخواست</button></div>
	</form>
	<?php endif; ?>
</div></div></section>
<?php
echo lmz_faq_block( 'gifts_faq', 'سوالات خرید سازمانی' ); // phpcs:ignore
while ( have_posts() ) {
	the_post();
	if ( get_the_content() ) {
		echo '<section class="sec seo-copy"><div class="container"><div class="entry">';
		the_content();
		echo '</div></div></section>';
	}
}
get_footer();
