<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $os = $d['orders']; $all = array_sum( array_column( $os, 'count' ) ); $fa = array( 'Lemomiz_FD_Jalali', 'to_persian_digits' ); ?>
<div class="lmz-dcard lmz-dash-orders lmz-clickable" data-href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'sales', $d['jy'], $d['jm'] ) ); ?>">
	<a class="lmz-card-go" href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'sales', $d['jy'], $d['jm'] ) ); ?>" aria-label="جزئیات" title="جزئیات"><?php echo Lemomiz_FD_UI::icon( 'arrow-left', 14 ); ?></a>
	<header class="lmz-dcard-head"><h3>وضعیت سفارش‌ها</h3><span class="lmz-dcard-meta"><?php echo esc_html( call_user_func( $fa, $all ) ); ?> سفارش در <?php echo esc_html( $d['label'] ); ?></span></header>
	<?php if ( ! $all ) : ?>
		<p class="lmz-empty-line">در این ماه سفارشی ثبت نشده است.</p>
	<?php else : ?>
		<div class="lmz-stack" role="img" aria-label="سهم هر وضعیت از سفارش‌ها">
			<?php foreach ( $os as $o ) : if ( ! $o['count'] ) { continue; } ?>
				<span style="flex:<?php echo esc_attr( $o['count'] ); ?>;background:<?php echo esc_attr( $o['color'] ); ?>" title="<?php echo esc_attr( $o['label'] . ': ' . $o['count'] ); ?>"></span>
			<?php endforeach; ?>
		</div>
		<ul class="lmz-status-grid">
			<?php foreach ( $os as $o ) : ?>
				<li class="<?php echo $o['count'] ? '' : 'is-zero'; ?>"><i style="background:<?php echo esc_attr( $o['color'] ); ?>"></i><span><?php echo esc_html( $o['label'] ); ?></span><b><?php echo esc_html( call_user_func( $fa, $o['count'] ) ); ?></b><small><?php echo esc_html( call_user_func( $fa, $all ? round( $o['count'] / $all * 100 ) : 0 ) ); ?>٪</small></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
