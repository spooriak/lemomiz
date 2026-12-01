<?php
/**
 * Template Name: جشنواره (یلدا)
 * Festival landing page; all content in Customizer > Lemomiz settings > Festival.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();
$lmz_wc   = function_exists( 'wc_get_product' );
$lmz_end  = lmz_fest_end();
$lmz_link = lmz( 'fest_banner_link' ) ? lmz( 'fest_banner_link' ) : lmz_gifts_url() . '#occasions';
?>
<?php if ( lmz( 'fest_banner' ) ) : ?>
<section class="y-banner"><a href="<?php echo esc_url( $lmz_link ); ?>"><img src="<?php echo esc_url( lmz( 'fest_banner' ) ); ?>" alt="<?php echo esc_attr( lmz( 'fest_name' ) ); ?>" width="1952" height="436"></a></section>
<?php endif; ?>
<section class="y-hero y-hero-strip"><div class="y-stars" aria-hidden="true"></div>
	<div class="container y-strip-in"><div class="y-copy"><span class="y-eyebrow"><?php echo esc_html( lmz( 'fest_eyebrow' ) ); ?></span>
		<h1><?php echo esc_html( lmz( 'fest_title' ) ); ?></h1><p><?php echo esc_html( lmz( 'fest_text' ) ); ?></p>
		<div class="y-ctas"><a class="y-btn" href="#deals">خرید هدیه ←</a><?php if ( lmz( 'fest_hafez' ) ) : ?><a class="y-btn ghost" href="#fal">فال حافظ بگیرید</a><?php endif; ?></div></div>
		<?php if ( $lmz_end ) : ?>
		<div class="y-cd" data-countdown-boxes="<?php echo esc_attr( $lmz_end ); ?>" aria-label="زمان باقی‌مانده تا پایان جشنواره"><div><b data-cd="d">۰</b><span>روز</span></div><div><b data-cd="h">۰۰</b><span>ساعت</span></div><div><b data-cd="m">۰۰</b><span>دقیقه</span></div><div><b data-cd="s">۰۰</b><span>ثانیه</span></div></div>
		<?php endif; ?>
	</div></section>
<?php
$lmz_perks = '';
foreach ( lmz_rows( 'fest_perks', 3 ) as $r ) {
	$lmz_perks .= '<div>' . lmz_icon( $r[0] ) . '<b>' . esc_html( $r[1] ) . '</b><small>' . esc_html( $r[2] ) . '</small></div>';
}
if ( $lmz_perks ) {
	echo '<section class="y-perks"><div class="container">' . $lmz_perks . '</div></section>'; // phpcs:ignore
}
?>
<div class="container"><?php echo lmz_crumbs( array( array( 'خانه', home_url( '/' ) ), array( lmz( 'fest_name' ), '' ) ) ); // phpcs:ignore ?></div>

<?php if ( lmz( 'fest_coupon' ) ) : ?>
<section class="sec"><div class="container y-offer">
	<div class="y-coupon"><span class="y-eyebrow dark">کد تخفیف</span><h2><?php echo esc_html( lmz( 'fest_coupon_h' ) ); ?></h2><p><?php echo esc_html( lmz( 'fest_coupon_text' ) ); ?></p>
		<button type="button" class="y-code" data-copy="<?php echo esc_attr( lmz( 'fest_coupon' ) ); ?>" aria-label="کپی کد تخفیف"><span dir="ltr"><?php echo esc_html( lmz( 'fest_coupon' ) ); ?></span><small>کپی کد</small></button></div>
	<ol class="y-tiers">
		<?php
		$lmz_steps = lmz_rows( 'fest_steps', 2 );
		foreach ( $lmz_steps as $i => $r ) {
			echo '<li class="' . ( count( $lmz_steps ) - 1 === $i ? 'hot' : '' ) . '"><b>' . esc_html( $r[0] ) . '</b><span>' . esc_html( $r[1] ) . '</span></li>';
		}
		?>
	</ol>
</div></section>
<?php endif; ?>

<?php
if ( $lmz_wc ) {
	/* best deals: products on sale, biggest discount first */
	$lmz_sale = array_filter( array_map( 'wc_get_product', array_slice( wc_get_product_ids_on_sale(), 0, 60 ) ) );
	$lmz_sale = array_filter( $lmz_sale, function ( $p ) { return $p->is_in_stock() && $p->is_visible() && ! $p->get_parent_id(); } );
	usort( $lmz_sale, function ( $a, $b ) { return lmz_discount( $b ) - lmz_discount( $a ); } );
	$lmz_deals = array_slice( $lmz_sale, 0, 8 );
	if ( $lmz_deals ) {
		echo '<section class="sec y-deals" id="deals"><div class="container">' . lmz_sec_title( 'پیشنهادهای ویژه ' . lmz( 'fest_name' ), 'بیشترین تخفیف‌های جشنواره؛ تا موجودی تمام نشده' ) . lmz_grid( $lmz_deals )
			. '<p class="center" style="margin-top:32px"><a class="btn-line" href="' . esc_url( lmz_shop_url() ) . '">همه محصولات جشنواره ←</a></p></div></section>'; // phpcs:ignore
	}

	/* budget guide */
	$lmz_tabs   = '';
	$lmz_panels = '';
	$lmz_pool   = array_filter( array_map( 'wc_get_product', wc_get_products( array( 'limit' => 80, 'status' => 'publish', 'stock_status' => 'instock', 'type' => array( 'simple', 'variable' ), 'return' => 'ids' ) ) ) );
	foreach ( lmz_rows( 'fest_budgets', 3 ) as $i => $r ) {
		$min   = (float) $r[1];
		$max   = (float) $r[2];
		$items = array_slice(
			array_values(
				array_filter(
					$lmz_pool,
					function ( $p ) use ( $min, $max ) {
						$v = lmz_toman( lmz_pinfo( $p )[0] );
						return $v >= $min && $v <= $max;
					}
				)
			),
			0,
			8
		);
		$key         = 'b' . $i;
		$lmz_tabs   .= '<button type="button" class="' . ( 0 === $i ? 'active' : '' ) . '" data-band="' . $key . '" aria-pressed="' . ( 0 === $i ? 'true' : 'false' ) . '">' . esc_html( $r[0] ) . '</button>';
		$lmz_panels .= '<div data-band-panel="' . $key . '"' . ( 0 === $i ? '' : ' hidden' ) . '>' . lmz_grid( $items ) . '</div>';
	}
	if ( $lmz_tabs ) {
		echo '<section class="sec y-guide"><div class="container center">' . lmz_sec_title( 'راهنمای هدیه', 'بودجه‌ات را انتخاب کن، بقیه‌اش با ما' ) . '<div class="tabs2 y-tabs" role="group" aria-label="بودجه هدیه">' . $lmz_tabs . '</div><div style="text-align:right">' . $lmz_panels . '</div></div></section>'; // phpcs:ignore
	}

	/* gift packs */
	$lmz_packs = '';
	foreach ( lmz_rows( 'fest_packs', 3 ) as $r ) {
		$p = lmz_product( $r[0] );
		if ( ! $p ) {
			continue;
		}
		$url        = $p->get_permalink();
		$lmz_packs .= '<div class="feat"><a class="ph" href="' . esc_url( $url ) . '">' . ( $r[2] ? '<span class="ribbon">' . esc_html( $r[2] ) . '</span>' : '' ) . lmz_img( $p->get_image_id(), '(max-width:900px) 90vw, 33vw', array( 'alt' => $p->get_name() ), 'woocommerce_single' ) . '</a>'
			. '<h3><a href="' . esc_url( $url ) . '">' . esc_html( $p->get_name() ) . '</a></h3><p>' . esc_html( $r[1] ) . '</p><a class="pc-price" href="' . esc_url( $url ) . '">' . lmz_card_price( $p ) . '<span class="arr">←</span></a></div>';
	}
	if ( $lmz_packs ) {
		echo '<section class="sec"><div class="container">' . lmz_sec_title( 'پک‌های هدیه', 'آماده، کامل و با قیمت بهتر از خرید تکی' ) . '<div class="feat3">' . $lmz_packs . '</div></div></section>'; // phpcs:ignore
	}
}

/* Hafez fortune */
if ( lmz( 'fest_hafez' ) ) {
	$lmz_hafez = array(
		array( 'صبح امید که بُد معتکف پردهٔ غیب', 'گو برون آی که کار شب تار آخر شد', 'تاریکی‌ها رو به پایان است و روزهای روشن در راه. امسال، سال شروع‌های تازه است؛ اولین قدم را روی کاغذ بنویس.', 'notepad-slim-silver' ),
		array( 'یوسف گم‌گشته بازآید به کنعان غم مخور', 'کلبهٔ احزان شود روزی گلستان غم مخور', 'آنچه از دست رفته، به شکلی بهتر برمی‌گردد. صبور باش و فضای اطرافت را گرم و آرام نگه دار.', 'deskpad-f-d-l' ),
		array( 'ستاره‌ای بدرخشید و ماه مجلس شد', 'دل رمیدهٔ ما را انیس و مونس شد', 'کسی تازه به جمع و کارت گرما می‌دهد. شب یلدا وقت قدردانی از همراهان است؛ هدیه‌ای کوچک، اثری بزرگ دارد.', 'coasters-f-d-4' ),
		array( 'دوش وقت سحر از غصه نجاتم دادند', 'واندر آن ظلمت شب آب حیاتم دادند', 'از دل همین روزهای شلوغ، فرصتی ناب بیرون می‌آید. نشانه‌ها را جدی بگیر و کارهایت را یکی‌یکی تیک بزن.', 'analog-paper-daily' ),
		array( 'شب قدر است و طی شد نامهٔ هجر', 'سلامٌ فیه حتی مطلع الفجر', 'دوری‌ها تمام می‌شود و شبی پربرکت پیش روست. میز کارت را برای روزهای خوب آماده کن.', 'desk-organizer-medium-pack' ),
		array( 'الا یا ایها الساقی ادر کأساً و ناولها', 'که عشق آسان نمود اول ولی افتاد مشکل‌ها', 'کاری که با شوق شروع کردی، کمی صبر و نظم می‌خواهد. قدم‌به‌قدم جلو برو تا به مقصد برسی.', 'felt-cable-organizers' ),
	);
	$lmz_fal = array();
	foreach ( $lmz_hafez as $h ) {
		$p         = $lmz_wc ? lmz_product( $h[3] ) : null;
		$lmz_fal[] = array( 'a' => $h[0], 'b' => $h[1], 't' => $h[2], 'u' => $p ? $p->get_permalink() : lmz_shop_url(), 'n' => $p ? $p->get_name() : 'فروشگاه' );
	}
	?>
	<section class="y-fal" id="fal"><div class="y-stars" aria-hidden="true"></div><div class="container"><div class="y-fal-in">
		<span class="y-eyebrow">سنت شب یلدا</span><h2>فال حافظ یلدایی</h2><p>نیت کن و دکمه را بزن؛ حافظ برایت یک بیت و ما یک پیشنهاد گرم داریم.</p>
		<div class="y-fal-card" data-fal-card hidden aria-live="polite"><blockquote><span data-fal-a></span><span data-fal-b></span><cite class="y-cite">حافظ</cite></blockquote><p data-fal-t></p><a class="y-btn small" data-fal-u href="#">پیشنهاد ما: <span data-fal-n></span> ←</a></div>
		<button type="button" class="y-btn" data-fal="<?php echo esc_attr( wp_json_encode( $lmz_fal, JSON_UNESCAPED_UNICODE ) ); ?>">نیت کن و فال بگیر</button></div></div></section>
	<?php
}
?>
<section class="sec"><div class="container note"><div class="ph"><img src="<?php echo esc_url( lmz( 'fest_wrap_img' ) ); ?>" alt="" loading="lazy"></div>
	<div><span class="eyebrow">بسته‌بندی هدیه</span><h2><?php echo esc_html( lmz( 'fest_wrap_title' ) ); ?></h2><p><?php echo esc_html( lmz( 'fest_wrap_text' ) ); ?></p><a class="btn-red" href="#deals">انتخاب هدیه ←</a></div></div></section>
<section class="sec y-corp"><div class="container y-corp-in"><div><h2><?php echo esc_html( lmz( 'fest_corp_title' ) ); ?></h2><p><?php echo esc_html( lmz( 'fest_corp_text' ) ); ?></p></div>
	<div class="flex" style="flex-wrap:wrap"><a class="y-btn" href="<?php echo esc_url( lmz_gifts_url() ); ?>">ثبت سفارش سازمانی ←</a><a class="y-btn ghost" href="<?php echo esc_url( lmz_gifts_url() . '#occasions' ); ?>"><?php echo esc_html( lmz( 'gift2_title' ) ); ?></a></div></div></section>
<?php
echo lmz_faq_block( 'fest_faq', 'سوالات ' . lmz( 'fest_name' ) ); // phpcs:ignore
while ( have_posts() ) {
	the_post();
	if ( get_the_content() ) {
		echo '<section class="sec seo-copy"><div class="container"><div class="entry">';
		the_content();
		echo '</div></div></section>';
	}
}
$lmz_posts = get_posts( array( 'numberposts' => 3 ) );
if ( $lmz_posts ) {
	echo '<section class="sec sand"><div class="container">' . lmz_sec_title( 'بیشتر بخوانید' ) . '<div class="jgrid">';
	foreach ( $lmz_posts as $r ) {
		echo lmz_post_card( $r ); // phpcs:ignore
	}
	echo '</div></div></section>';
}
get_footer();
