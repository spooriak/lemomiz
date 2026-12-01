<?php
/**
 * Site footer: newsletter, link columns, contact, trust and payment badges.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

$lmz_shop_links = array( array( lmz( 'fest_menu_label' ), 'festival' ) );
foreach ( array( 'desk-pads', 'mousepads', 'coaster', 'organizers', 'notepad', 'paper-stands', 'monitor-stand', 'special-pack' ) as $lmz_slug ) {
	$lmz_t = get_term_by( 'slug', $lmz_slug, 'product_cat' );
	if ( $lmz_t ) {
		$lmz_shop_links[] = array( $lmz_t->name, 'cat:' . $lmz_slug );
	}
}
$lmz_help  = array( array( 'پیگیری سفارش', 'page:order-tracking' ), array( 'ارسال و مرجوعی', 'page:terms' ), array( 'سوالات متداول', 'page:contact_us' ), array( 'حساب کاربری', 'page:my-account' ), array( 'شرایط و قوانین', 'page:terms' ), array( 'حریم خصوصی', 'page:privacy_policy' ) );
$lmz_about = array( array( 'داستان لمومیز', 'page:about-us' ), array( 'مجله لمومیز', 'blog' ), array( lmz( 'gifts_label' ), 'gifts' ) );
?>
</main>
<footer class="ft">
	<?php if ( lmz( 'news_on' ) ) : ?>
	<div class="ft-news"><div class="container">
		<h2><?php echo esc_html( lmz( 'news_title' ) ); ?></h2>
		<p><?php echo esc_html( lmz( 'news_text' ) ); ?></p>
		<p><?php echo esc_html( lmz( 'news_text2' ) ); ?></p>
		<form method="post" action="<?php echo esc_url( lmz( 'news_action' ) ? lmz( 'news_action' ) : admin_url( 'admin-post.php' ) ); ?>">
			<?php if ( ! lmz( 'news_action' ) ) : ?>
			<input type="hidden" name="action" value="lmz_form"><input type="hidden" name="lmz_kind" value="newsletter"><?php wp_nonce_field( 'lmz_form', 'lmz_nonce' ); ?>
			<?php endif; ?>
			<label class="sr-only" for="ft-m"><?php echo esc_html( lmz( 'news_placeholder' ) ); ?></label><input id="ft-m" name="contact" required placeholder="<?php echo esc_attr( lmz( 'news_placeholder' ) ); ?>"><button><?php echo esc_html( lmz( 'news_btn' ) ); ?></button>
		</form>
	</div></div>
	<?php endif; ?>
	<div class="container ft-main">
		<?php
		echo lmz_footer_col( 'footer-shop', lmz( 'ft_col1' ), $lmz_shop_links ); // phpcs:ignore
		echo lmz_footer_col( 'footer-help', lmz( 'ft_col2' ), $lmz_help ); // phpcs:ignore
		echo lmz_footer_col( 'footer-about', lmz( 'ft_col3' ), $lmz_about ); // phpcs:ignore
		?>
		<div class="ft-col"><h3><?php echo esc_html( lmz( 'ft_col4' ) ); ?></h3>
			<ul class="ft-contact">
				<?php if ( lmz( 'ch_email' ) ) : ?><li><a href="mailto:<?php echo esc_attr( lmz( 'ch_email' ) ); ?>"><?php echo esc_html( lmz( 'ch_email' ) ); ?></a></li><?php endif; ?>
				<?php if ( lmz( 'ch_phone' ) ) : ?><li><a href="tel:<?php echo esc_attr( lmz( 'ch_phone_raw' ) ); ?>"><?php echo esc_html( lmz( 'ch_phone' ) ); ?></a></li><?php endif; ?>
				<?php if ( lmz( 'ch_hours' ) ) : ?><li><?php echo esc_html( lmz( 'ch_hours' ) ); ?></li><?php endif; ?>
				<?php if ( lmz( 'ch_address' ) ) : ?><li><?php echo esc_html( lmz( 'ch_address' ) ); ?></li><?php endif; ?>
			</ul><?php echo lmz_social_links(); // phpcs:ignore ?></div>
	</div>
	<div class="container ft-trust">
		<div><h3><?php echo esc_html( lmz( 'ft_trust_h' ) ); ?></h3><div class="ft-badges"><?php echo lmz( 'ft_trust' ); // phpcs:ignore -- admin-supplied badge code ?></div></div>
		<div><h3><?php echo esc_html( lmz( 'ft_pay_h' ) ); ?></h3><div class="ft-badges">
			<?php
			foreach ( lmz_rows( 'ft_pay', 3 ) as $lmz_b ) {
				$lmz_im = '<img src="' . esc_url( $lmz_b[0] ) . '" alt="' . esc_attr( $lmz_b[1] ) . '" referrerpolicy="origin" loading="lazy">';
				echo $lmz_b[2] ? '<a href="' . esc_url( $lmz_b[2] ) . '" target="_blank" rel="noopener" referrerpolicy="origin" title="' . esc_attr( $lmz_b[1] ) . '">' . $lmz_im . '</a>' : '<span title="' . esc_attr( $lmz_b[1] ) . '">' . $lmz_im . '</span>'; // phpcs:ignore
			}
			?>
		</div></div>
	</div>
	<div class="ft-bottom"><div class="container">
		<span><?php echo esc_html( lmz( 'ft_copy' ) ); ?></span>
		<ul><li><a href="<?php echo esc_url( lmz_link( 'page:terms' ) ); ?>">شرایط و قوانین</a></li><li><a href="<?php echo esc_url( lmz_link( 'page:privacy_policy' ) ); ?>">حریم خصوصی</a></li></ul>
	</div></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
