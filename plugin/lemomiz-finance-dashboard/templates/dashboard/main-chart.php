<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $cur = Lemomiz_FD_Settings::get( 'currency_label', 'تومان' ); $ranges = array( '7d' => '۷ روز', '30d' => '۳۰ روز', '3m' => '۳ ماه', '6m' => '۶ ماه', '12m' => '۱۲ ماه' ); ?>
<section class="lmz-dcard lmz-dash-main" aria-labelledby="lmz-main-t">
	<header class="lmz-dcard-head">
		<div>
			<h3 id="lmz-main-t">درآمد، هزینه و سود</h3>
			<p class="lmz-dcard-sub">بازه‌ی روزانه بر اساس پول واقعی ورودی و خروجی است؛ بازه‌های ماهانه از گزارش هر ماه.</p>
		</div>
		<div class="lmz-range" role="tablist" aria-label="بازه‌ی زمانی">
			<?php foreach ( $ranges as $rk => $rl ) : ?>
				<button type="button" role="tab" class="lmz-range-btn <?php echo '6m' === $rk ? 'is-active' : ''; ?>" data-range="<?php echo esc_attr( $rk ); ?>" aria-selected="<?php echo '6m' === $rk ? 'true' : 'false'; ?>"><?php echo esc_html( $rl ); ?></button>
			<?php endforeach; ?>
		</div>
	</header>
	<div class="lmz-main-sum" aria-live="polite">
		<span class="is-rev"><i></i>درآمد <b data-sum="revenue">-</b></span>
		<span class="is-exp"><i></i>هزینه <b data-sum="expense">-</b></span>
		<span class="is-prof"><i></i>سود <b data-sum="profit">-</b></span>
	</div>
	<div class="lmz-main-chart"><canvas id="lmz-main-chart" role="img" aria-label="نمودار درآمد، هزینه و سود"></canvas></div>
	<script type="application/json" id="lmz-main-data"><?php echo wp_json_encode( array( 'ranges' => $d['ranges'], 'currency' => $cur, 'default' => '6m' ) ); ?></script>
</section>
