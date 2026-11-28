<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $cf = $d['cashflow']; $cur = Lemomiz_FD_Settings::get( 'currency_label', 'تومان' ); $mx = max( 1, $cf['in'], $cf['out'] ); ?>
<div class="lmz-dcard lmz-dash-cash lmz-clickable" data-href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'expenses', $d['jy'], $d['jm'] ) ); ?>">
	<a class="lmz-card-go" href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'expenses', $d['jy'], $d['jm'] ) ); ?>" aria-label="جزئیات" title="جزئیات"><?php echo Lemomiz_FD_UI::icon( 'arrow-left', 14 ); ?></a>
	<header class="lmz-dcard-head"><h3>جریان نقدی ماه <?php echo Lemomiz_FD_UI::info( 'دریافت = پول واقعاً دریافت‌شده از فروش (نقدی و تسویه‌ی اقساط). پرداخت = هزینه‌های محقق‌شده + حقوق پرداخت‌شده + اقساط پرداخت‌شده.' ); ?></h3></header>
	<div class="lmz-cash-net <?php echo $cf['net'] >= 0 ? 'is-pos' : 'is-neg'; ?>">
		<small>جریان نقدی خالص</small>
		<b><?php echo $cf['net'] >= 0 ? '+' : '−'; ?><?php echo esc_html( Lemomiz_FD_Jalali::money( abs( $cf['net'] ) ) ); ?></b><span><?php echo esc_html( $cur ); ?></span>
	</div>
	<div class="lmz-cash-rows">
		<div class="lmz-cash-row is-in"><span>دریافت</span><span class="lmz-cash-bar"><i style="width:<?php echo esc_attr( round( $cf['in'] / $mx * 100, 1 ) ); ?>%"></i></span><b><?php echo esc_html( Lemomiz_FD_UI::millions_label( $cf['in'] ) ); ?></b></div>
		<div class="lmz-cash-row is-out"><span>پرداخت</span><span class="lmz-cash-bar"><i style="width:<?php echo esc_attr( round( $cf['out'] / $mx * 100, 1 ) ); ?>%"></i></span><b><?php echo esc_html( Lemomiz_FD_UI::millions_label( $cf['out'] ) ); ?></b></div>
	</div>
	<ul class="lmz-cash-parts">
		<li><span>هزینه‌ها</span><b><?php echo esc_html( Lemomiz_FD_UI::millions_label( $cf['parts']['expense'] ) ); ?></b></li>
		<li><span>حقوق</span><b><?php echo esc_html( Lemomiz_FD_UI::millions_label( $cf['parts']['salary'] ) ); ?></b></li>
		<li><span>اقساط</span><b><?php echo esc_html( Lemomiz_FD_UI::millions_label( $cf['parts']['installment'] ) ); ?></b></li>
	</ul>
</div>
