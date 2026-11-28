<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $d = Lemomiz_FD_Insights::dashboard( $jy, $jm ); $today_sales = Lemomiz_FD_WooCommerce_Reader::get_today_sales(); $fa = array( 'Lemomiz_FD_Jalali', 'to_persian_digits' ); $part = function ( $name ) use ( $d ) { include LEMOMIZ_FD_DIR . 'templates/dashboard/' . $name . '.php'; }; ?>
<div class="lmz-dash">
	<div class="lmz-dash-head">
		<div>
			<h2 class="lmz-dash-title">نمای کلی کسب‌وکار</h2>
			<p class="lmz-dash-sub"><?php echo esc_html( $d['label'] ); ?><?php echo $d['is_now'] ? ' · تا امروز' : ''; ?>
				<span class="lmz-dash-today">فروش امروز <b><?php echo esc_html( Lemomiz_FD_UI::millions_label( $today_sales['total'] ) ); ?></b> (<?php echo esc_html( call_user_func( $fa, $today_sales['count'] ) ); ?> سفارش) · <span id="lmz-live-clock">-</span></span>
			</p>
		</div>
		<?php echo Lemomiz_FD_UI::period_picker( 'dashboard', $jy, $jm ); ?>
	</div>

	<div class="lmz-dash-grid">
		<?php $part( 'kpis' ); ?>
		<?php $part( 'main-chart' ); ?>
		<?php $part( 'cashflow' ); ?>
		<?php $part( 'liabilities' ); ?>
		<?php $part( 'upcoming' ); ?>
		<?php $part( 'orders' ); ?>
		<?php $part( 'alerts' ); ?>
		<?php $part( 'products' ); ?>
		<?php $part( 'inventory' ); ?>
		<?php $part( 'summary' ); ?>
	</div>
</div>

<!--lmz-shared:foot-->
<p class="lmz-note"><b>سود خالص ماه</b> = درآمد − هزینه‌های محقق‌شده − حقوق تعلق‌گرفته − اقساط سررسید ماه. <b>جریان نقدی</b> پول واقعی ورودی و خروجی حساب‌هاست و با سود فرق دارد: فروش قسطی هنوز وصول‌نشده در سود هست ولی در جریان نقدی نیست.</p>
<p class="lmz-note">درصدها با ماه قبل مقایسه می‌شوند و نمودارهای کوچک روند شش ماه اخیر را نشان می‌دهند. روی هر کارت بزنید تا به بخش جزئیاتش بروید.</p>
<!--/lmz-shared-->
