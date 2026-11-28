<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $u = $d['upcoming']; $fa = array( 'Lemomiz_FD_Jalali', 'to_persian_digits' ); $lst = array_slice( $u['items'], 0, 5 ); $st = array( 'overdue' => array( 'سررسید گذشته', 'is-bad' ), 'soon' => array( 'این هفته', 'is-warn' ), 'later' => array( 'پیش‌رو', 'is-idle' ) ); ?>
<section class="lmz-dcard lmz-dash-up" aria-labelledby="lmz-up-t">
	<header class="lmz-dcard-head"><h3 id="lmz-up-t">پرداخت‌ها و تعهدات پیش‌رو</h3><a class="lmz-dcard-link" href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'loans' ) ); ?>">همه</a></header>
	<div class="lmz-up-sum">
		<div><b><?php echo esc_html( call_user_func( $fa, $u['sum']['week']['n'] ) ); ?></b><span>پرداخت در ۷ روز آینده</span><small><?php echo esc_html( Lemomiz_FD_UI::millions_label( $u['sum']['week']['amount'] ) ); ?></small></div>
		<div><b><?php echo esc_html( call_user_func( $fa, $u['sum']['inst30']['n'] ) ); ?></b><span>قسط در ۳۰ روز آینده</span><small><?php echo esc_html( Lemomiz_FD_UI::millions_label( $u['sum']['inst30']['amount'] ) ); ?></small></div>
	</div>
	<?php if ( empty( $lst ) ) : ?>
		<p class="lmz-empty-line">در ۳۰ روز آینده پرداختی ثبت نشده است.</p>
	<?php else : ?>
		<ul class="lmz-up-list">
			<?php foreach ( $lst as $it ) : $s = $st[ $it['state'] ]; ?>
				<li><a href="<?php echo esc_url( $it['url'] ); ?>">
					<span class="lmz-up-date"><?php echo esc_html( Lemomiz_FD_Jalali::to_shamsi_string( $it['date'] ) ); ?></span>
					<span class="lmz-up-title"><?php echo esc_html( $it['title'] ); ?></span>
					<span class="lmz-up-amt"><?php echo esc_html( Lemomiz_FD_UI::millions_label( $it['amount'] ) ); ?></span>
					<span class="lmz-tag <?php echo esc_attr( $s[1] ); ?>"><?php echo esc_html( $s[0] ); ?></span>
				</a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
