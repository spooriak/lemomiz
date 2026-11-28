<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $lv = array( 'critical' => 'فوری', 'warning' => 'هشدار', 'info' => 'اطلاع', 'positive' => 'مثبت' ); ?>
<section class="lmz-dcard lmz-dash-alerts" aria-labelledby="lmz-al-t">
	<header class="lmz-dcard-head"><h3 id="lmz-al-t">هشدارهای کسب‌وکار</h3><a class="lmz-dcard-link" href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'notifications' ) ); ?>">اعلان‌ها</a></header>
	<?php if ( empty( $d['alerts'] ) ) : ?>
		<p class="lmz-empty-line is-good"><?php echo Lemomiz_FD_UI::icon( 'check-circle', 16 ); ?> همه‌چیز آرام است؛ موردی برای توجه نیست.</p>
	<?php else : ?>
		<ul class="lmz-alerts">
			<?php foreach ( array_slice( $d['alerts'], 0, 6 ) as $a ) : ?>
				<li class="is-<?php echo esc_attr( $a['level'] ); ?>">
					<?php if ( $a['url'] ) : ?><a href="<?php echo esc_url( $a['url'] ); ?>"><?php else : ?><span class="lmz-alert-in"><?php endif; ?>
					<i aria-hidden="true"></i><span class="lmz-alert-lv"><?php echo esc_html( $lv[ $a['level'] ] ); ?></span><span class="lmz-alert-tx"><?php echo esc_html( $a['text'] ); ?></span>
					<?php echo $a['url'] ? '</a>' : '</span>'; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
