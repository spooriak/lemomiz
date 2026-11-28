<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $k = $d['kpis']; $cur = Lemomiz_FD_Settings::get( 'currency_label', 'تومان' ); $fa = array( 'Lemomiz_FD_Jalali', 'to_persian_digits' ); $sgn = function ( $v ) { return ( (float) $v < 0 ? '−' : '' ) . Lemomiz_FD_Jalali::money( abs( (float) $v ) ); }; $tone = function ( $delta, $invert = false ) { if ( null === $delta || abs( $delta ) < 1 ) { return 'neutral'; } return ( $delta > 0 xor $invert ) ? 'good' : 'bad'; }; $u_sales = Lemomiz_FD_Admin_App::view_url( 'sales', $d['jy'], $d['jm'] ); $u_rep = Lemomiz_FD_Admin_App::view_url( 'report', $d['jy'], $d['jm'] ); $u_fin = Lemomiz_FD_Admin_App::view_url( 'finspace' ); $mg = $k['margin']['value']; ?>
<section class="lmz-dash-kpis" aria-label="شاخص‌های اصلی">
	<div class="lmz-kpi-hero is-brand lmz-clickable" data-href="<?php echo esc_url( $u_sales ); ?>">
		<a class="lmz-card-go" href="<?php echo esc_url( $u_sales ); ?>" aria-label="جزئیات" title="جزئیات"><?php echo Lemomiz_FD_UI::icon( 'arrow-left', 14 ); ?></a>
		<span class="lmz-kpi-hero-top"><span class="lmz-kpi-dot" aria-hidden="true"><?php echo Lemomiz_FD_UI::icon( 'bag', 18 ); ?></span><span class="lmz-kpi-t">فروش ماه</span></span>
		<b class="lmz-kpi-big" data-count="<?php echo esc_attr( round( $k['revenue']['value'] ) ); ?>"><?php echo esc_html( $sgn( $k['revenue']['value'] ) ); ?></b><small class="lmz-kpi-cur"><?php echo esc_html( $cur ); ?></small>
		<span class="lmz-kpi-foot"><?php echo Lemomiz_FD_UI::delta( $k['revenue']['delta'] ); ?><?php echo Lemomiz_FD_UI::sparkline( $k['revenue']['spark'], $tone( $k['revenue']['delta'] ), 120, 40 ); ?></span>
		<span class="lmz-kpi-cmp">ماه قبل: <?php echo esc_html( Lemomiz_FD_UI::millions_label( $k['revenue']['prev'] ) ); ?></span>
	</div>
	<div class="lmz-kpi-hero <?php echo $k['profit']['value'] < 0 ? 'is-bad' : 'is-good'; ?> lmz-clickable" data-href="<?php echo esc_url( $u_rep ); ?>">
		<a class="lmz-card-go" href="<?php echo esc_url( $u_rep ); ?>" aria-label="جزئیات" title="جزئیات"><?php echo Lemomiz_FD_UI::icon( 'arrow-left', 14 ); ?></a>
		<span class="lmz-kpi-hero-top"><span class="lmz-kpi-dot" aria-hidden="true"><?php echo Lemomiz_FD_UI::icon( 'wallet', 18 ); ?></span><span class="lmz-kpi-t">سود خالص ماه <?php echo Lemomiz_FD_UI::info( 'درآمد − هزینه‌های محقق‌شده − حقوق تعلق‌گرفته − اقساط سررسید ماه' ); ?></span></span>
		<b class="lmz-kpi-big" data-count="<?php echo esc_attr( round( $k['profit']['value'] ) ); ?>"><?php echo esc_html( $sgn( $k['profit']['value'] ) ); ?></b><small class="lmz-kpi-cur"><?php echo esc_html( $cur ); ?></small>
		<span class="lmz-kpi-foot"><?php echo Lemomiz_FD_UI::delta( $k['profit']['delta'] ); ?><?php echo Lemomiz_FD_UI::sparkline( $k['profit']['spark'], $tone( $k['profit']['delta'] ), 120, 40 ); ?></span>
		<span class="lmz-kpi-cmp">ماه قبل: <?php echo esc_html( Lemomiz_FD_UI::millions_label( $k['profit']['prev'] ) ); ?></span>
	</div>
	<div class="lmz-kpi-minis">
		<div class="lmz-kpi-mini lmz-clickable" data-href="<?php echo esc_url( $u_sales ); ?>">
			<a class="lmz-card-go" href="<?php echo esc_url( $u_sales ); ?>" aria-label="جزئیات" title="جزئیات"><?php echo Lemomiz_FD_UI::icon( 'arrow-left', 14 ); ?></a>
			<span class="lmz-kpi-t">تعداد سفارش‌ها</span>
			<span class="lmz-kpi-line"><b data-count="<?php echo esc_attr( (int) $k['orders']['value'] ); ?>"><?php echo esc_html( Lemomiz_FD_Jalali::money( $k['orders']['value'] ) ); ?></b><?php echo Lemomiz_FD_UI::sparkline( $k['orders']['spark'], $tone( $k['orders']['delta'] ), 64, 24 ); ?></span>
			<?php echo Lemomiz_FD_UI::delta( $k['orders']['delta'] ); ?>
		</div>
		<div class="lmz-kpi-mini lmz-clickable" data-href="<?php echo esc_url( $u_rep ); ?>">
			<a class="lmz-card-go" href="<?php echo esc_url( $u_rep ); ?>" aria-label="جزئیات" title="جزئیات"><?php echo Lemomiz_FD_UI::icon( 'arrow-left', 14 ); ?></a>
			<span class="lmz-kpi-t">حاشیه سود</span>
			<span class="lmz-kpi-line"><b><?php echo null === $mg ? '-' : esc_html( call_user_func( $fa, number_format( $mg, 1 ) ) . '٪' ); ?></b><?php echo Lemomiz_FD_UI::sparkline( $k['margin']['spark'], $tone( $k['margin']['delta'] ), 64, 24 ); ?></span>
			<?php echo Lemomiz_FD_UI::delta( $k['margin']['delta'], false, true ); ?>
		</div>
		<div class="lmz-kpi-mini lmz-clickable" data-href="<?php echo esc_url( $u_sales ); ?>">
			<a class="lmz-card-go" href="<?php echo esc_url( $u_sales ); ?>" aria-label="جزئیات" title="جزئیات"><?php echo Lemomiz_FD_UI::icon( 'arrow-left', 14 ); ?></a>
			<span class="lmz-kpi-t">میانگین مبلغ سفارش</span>
			<span class="lmz-kpi-line"><b data-count="<?php echo esc_attr( round( $k['aov']['value'] ) ); ?>"><?php echo esc_html( Lemomiz_FD_Jalali::money( $k['aov']['value'] ) ); ?></b><?php echo Lemomiz_FD_UI::sparkline( $k['aov']['spark'], $tone( $k['aov']['delta'] ), 64, 24 ); ?></span>
			<?php echo Lemomiz_FD_UI::delta( $k['aov']['delta'] ); ?>
		</div>
		<div class="lmz-kpi-mini lmz-clickable" data-href="<?php echo esc_url( $u_fin ); ?>">
			<a class="lmz-card-go" href="<?php echo esc_url( $u_fin ); ?>" aria-label="جزئیات" title="جزئیات"><?php echo Lemomiz_FD_UI::icon( 'arrow-left', 14 ); ?></a>
			<span class="lmz-kpi-t">نقدینگی کسب‌وکار <?php echo Lemomiz_FD_UI::info( 'جمع مانده‌ی امروز حساب‌های فعال کسب‌وکار. زیر آن، جریان نقدی خالص ماه انتخاب‌شده آمده است.' ); ?></span>
			<span class="lmz-kpi-line"><b class="<?php echo $k['cash']['value'] < 0 ? 'lmz-neg' : ''; ?>"><?php echo esc_html( $sgn( $k['cash']['value'] ) ); ?></b></span>
			<span class="lmz-delta <?php echo $k['cash']['net'] >= 0 ? 'is-up' : 'is-down'; ?>"><b><?php echo $k['cash']['net'] >= 0 ? '+' : '−'; ?><?php echo esc_html( Lemomiz_FD_UI::millions_label( abs( $k['cash']['net'] ) ) ); ?></b> <small>جریان نقدی ماه</small></span>
		</div>
	</div>
</section>
