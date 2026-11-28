<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $l = $d['liab']; $rows = array( array( 'کل مطالبات', $l['receivables'], '', Lemomiz_FD_Admin_App::view_url( 'gateways' ) ), array( 'مطالبات سررسید گذشته', $l['overdue_rcv'], $l['overdue_rcv'] > 0.5 ? 'is-warn' : '', Lemomiz_FD_Admin_App::view_url( 'gateways' ) ), array( 'بدهی‌ها و تعهدات باقی‌مانده', $l['debts'], '', Lemomiz_FD_Admin_App::view_url( 'loans' ) ), array( 'اقساط این ماه', $l['inst_month'], '', Lemomiz_FD_Admin_App::view_url( 'loans' ) ), array( 'قسط سررسیدشده‌ی پرداخت‌نشده', $l['inst_unpaid'], $l['inst_unpaid'] > 0.5 ? 'is-warn' : '', Lemomiz_FD_Admin_App::view_url( 'loans' ) ), array( 'تعهدات ۳۰ روز آینده', $l['next30'], '', Lemomiz_FD_Admin_App::view_url( 'loans' ) ), array( 'حقوق پرداخت‌نشده‌ی اعضا', $l['salary_due'], $l['salary_due'] > 0.5 ? 'is-soft' : '', Lemomiz_FD_Admin_App::view_url( 'finspace' ) ), ); ?>
<section class="lmz-dcard lmz-dash-liab" aria-labelledby="lmz-liab-t">
	<header class="lmz-dcard-head"><h3 id="lmz-liab-t">مطالبات و بدهی‌ها</h3></header>
	<ul class="lmz-kv-list">
		<?php foreach ( $rows as $r ) : ?>
			<li class="<?php echo esc_attr( $r[2] ); ?>"><a href="<?php echo esc_url( $r[3] ); ?>"><span><?php echo 'is-warn' === $r[2] ? Lemomiz_FD_UI::icon( 'alert', 13 ) . ' ' : ''; ?><?php echo esc_html( $r[0] ); ?></span><b><?php echo esc_html( Lemomiz_FD_UI::millions_label( $r[1] ) ); ?></b></a></li>
		<?php endforeach; ?>
	</ul>
</section>
