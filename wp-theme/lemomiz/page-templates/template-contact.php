<?php
/**
 * Template Name: تماس با ما
 * Contact page: info cards, message form, contact channels and FAQ.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

get_header();
$lmz_sent = isset( $_GET['lmz_sent'] ) && 'contact' === $_GET['lmz_sent']; // phpcs:ignore WordPress.Security.NonceVerification
?>
<div class="container">
	<?php echo lmz_crumbs( array( array( 'خانه', home_url( '/' ) ), array( get_the_title(), '' ) ) ); // phpcs:ignore ?>
	<?php echo lmz_simple_head( get_the_title(), 'هر پرسش شما برای ما اهمیت دارد. برای پیگیری سفارش، مشاوره خرید یا همکاری، از راه‌های زیر با ما در ارتباط باشید.' ); // phpcs:ignore ?>
	<div class="info3">
		<div class="icard"><h2><?php echo lmz_icon( 'mail' ); // phpcs:ignore ?> پشتیبانی</h2><p>پیگیری سفارشات:<br><a href="mailto:<?php echo esc_attr( lmz( 'ch_email' ) ); ?>"><b><?php echo esc_html( lmz( 'ch_email' ) ); ?></b></a></p><?php if ( lmz( 'ch_email2' ) ) : ?><p>مدیریت و همکاری:<br><a href="mailto:<?php echo esc_attr( lmz( 'ch_email2' ) ); ?>"><b><?php echo esc_html( lmz( 'ch_email2' ) ); ?></b></a></p><?php endif; ?><p><a href="tel:<?php echo esc_attr( lmz( 'ch_phone_raw' ) ); ?>"><b><?php echo esc_html( lmz( 'ch_phone' ) ); ?></b></a></p></div>
		<div class="icard"><h2><?php echo lmz_icon( 'clock' ); // phpcs:ignore ?> ساعت کاری و آدرس</h2><p><?php echo esc_html( lmz( 'ch_hours' ) ); ?></p><p><?php echo esc_html( lmz( 'ch_address' ) ); ?></p></div>
		<div class="icard"><h2><?php echo lmz_icon( 'share' ); // phpcs:ignore ?> شبکه‌های اجتماعی</h2><p>ما را دنبال کنید و از آخرین اخبار لمومیز باخبر شوید.</p><?php echo lmz_social_links(); // phpcs:ignore ?></div>
	</div>
	<?php
	while ( have_posts() ) {
		the_post();
		if ( get_the_content() ) {
			echo '<div class="entry" style="margin-top:32px">';
			the_content();
			echo '</div>';
		}
	}
	?>
	<section class="sec"><div class="panel2" style="max-width:820px;margin:0 auto"><h2 style="font-size:24px;font-weight:500;margin-top:0">پیام بفرستید</h2>
		<?php if ( $lmz_sent ) : ?><div class="notice" id="sent">پیام شما ارسال شد؛ به‌زودی پاسخ می‌دهیم.</div><?php endif; ?>
		<form class="form-grid" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php echo lmz_form_fields( 'contact' ); // phpcs:ignore ?>
			<div class="field"><label for="c-n">نام <span class="req">*</span></label><input id="c-n" name="name" required autocomplete="name"></div>
			<div class="field"><label for="c-m">موبایل یا ایمیل <span class="req">*</span></label><input id="c-m" name="contact" required></div>
			<div class="field full"><label for="c-s">موضوع</label><select id="c-s" name="subject"><option>پیگیری سفارش</option><option>مشاوره خرید</option><option>خرید سازمانی</option><option>همکاری</option><option>سایر</option></select></div>
			<div class="field full"><label for="c-t">پیام <span class="req">*</span></label><textarea id="c-t" name="message" required></textarea></div>
			<div class="full"><button class="atc" style="max-width:220px;min-height:50px">ارسال پیام</button></div>
		</form></div></section>
</div>
<?php
echo lmz_contact_channels(); // phpcs:ignore
echo lmz_faq_block( 'contact_faq' ); // phpcs:ignore
get_footer();
