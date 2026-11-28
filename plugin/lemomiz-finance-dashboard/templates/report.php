<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $cur = Lemomiz_FD_Settings::get( 'currency_label', 'تومان' ); $cats = Lemomiz_FD_Calculator::expense_categories(); $mode = isset( $_GET['mode'] ) && 'annual' === $_GET['mode'] ? 'annual' : 'monthly'; $fa = array( 'Lemomiz_FD_Jalali', 'to_persian_digits' ); $money = function ( $v ) { return ( (float) $v < 0 ? '−' : '' ) . Lemomiz_FD_Jalali::money( abs( (float) $v ) ); }; $mil = array( 'Lemomiz_FD_UI', 'millions_label' ); $pctf = function ( $v ) use ( $fa ) { return null === $v ? '-' : call_user_func( $fa, number_format( (float) $v, 1 ) ) . '٪'; }; $kpi = function ( $label, $value, $delta, $invert = false, $tone = '', $info = '' ) { ob_start(); ?>
	<div class="lmz-rkpi <?php echo esc_attr( $tone ); ?>">
		<span class="lmz-kpi-t"><?php echo esc_html( $label ); ?><?php echo '' !== $info ? ' ' . Lemomiz_FD_UI::info( $info ) : ''; ?></span>
		<b><?php echo esc_html( $value ); ?></b>
		<?php echo $delta; ?>
	</div>
	<?php
 return ob_get_clean(); }; $tab_url = function ( $m ) use ( $jy, $jm ) { return Lemomiz_FD_Admin_App::view_url( 'report', $jy, $jm, array( 'mode' => $m ) ); }; ?>
<div class="lmz-report">
	<?php
 if ( 'monthly' === $mode ) { list( $cy_, $cm_ ) = Lemomiz_FD_Jalali::current_shamsi(); $bar_sums = array(); for ( $bi = 1; $bi <= 12; $bi++ ) { if ( (int) $jy > (int) $cy_ || ( (int) $jy === (int) $cy_ && $bi > (int) $cm_ ) ) { $bar_sums[ $bi ] = array( 'text' => '-', 'title' => 'ماه آینده' ); continue; } $bn = Lemomiz_FD_Insights::month_numbers( $jy, $bi ); $bar_sums[ $bi ] = abs( $bn['profit'] ) < 0.5 ? array( 'text' => '-', 'title' => 'بدون سود و زیان' ) : array( 'text' => ( $bn['profit'] < 0 ? '−' : '' ) . Lemomiz_FD_UI::millions_label( abs( $bn['profit'] ) ), 'title' => 'سود خالص: ' . $money( $bn['profit'] ) . ' ' . $cur ); } echo Lemomiz_FD_Admin_App::month_link_bar( 'report', $jy, $jm, array( 'mode' => 'monthly' ), 'سود خالص ماه‌های سال ' . call_user_func( $fa, $jy ), $bar_sums ); } ?>
	<div class="lmz-dash-head">
		<div>
			<h2 class="lmz-dash-title"><?php echo 'annual' === $mode ? 'گزارش سالانه' : esc_html( 'گزارش ' . Lemomiz_FD_Jalali::$months[ (int) $jm ] . ' ' . call_user_func( $fa, $jy ) ); ?></h2>
			<p class="lmz-dash-sub"><?php echo 'annual' === $mode ? esc_html( 'سال ' . call_user_func( $fa, $jy ) . ' در مقایسه با سال قبل' ) : 'در مقایسه با ماه قبل'; ?></p>
		</div>
		<div class="lmz-report-tools">
			<div class="lmz-seg-tabs" role="tablist" aria-label="نوع گزارش">
				<a class="lmz-seg-tab <?php echo 'monthly' === $mode ? 'is-active' : ''; ?>" href="<?php echo esc_url( $tab_url( 'monthly' ) ); ?>" role="tab" aria-selected="<?php echo 'monthly' === $mode ? 'true' : 'false'; ?>">ماهانه</a>
				<a class="lmz-seg-tab <?php echo 'annual' === $mode ? 'is-active' : ''; ?>" href="<?php echo esc_url( $tab_url( 'annual' ) ); ?>" role="tab" aria-selected="<?php echo 'annual' === $mode ? 'true' : 'false'; ?>">سالانه</a>
			</div>
			<?php if ( 'annual' === $mode ) : ?>
				<?php echo Lemomiz_FD_UI::period_picker( 'report', $jy, $jm, array( 'mode' => $mode ), false ); ?>
			<?php endif; ?>
			<button type="button" class="lmz-btn lmz-btn-light lmz-btn-iconic" onclick="window.print()" title="چاپ گزارش"><?php echo Lemomiz_FD_UI::icon( 'download', 15 ); ?><span class="lmz-btn-text">چاپ</span></button>
		</div>
	</div>

<?php if ( 'monthly' === $mode ) : $now = Lemomiz_FD_Insights::month_numbers( $jy, $jm ); list( $py_, $pm_ ) = Lemomiz_FD_Insights::shift( $jy, $jm, -1 ); $prev = Lemomiz_FD_Insights::month_numbers( $py_, $pm_ ); $r = $now['report']; $pr = $prev['report']; $rs = Lemomiz_FD_Calculator::reserve_status( $jy, $jm ); $basis_cash = 'cash' === $r['calc_basis']; $cat_items = array(); foreach ( (array) $r['expenses_by_cat'] as $ck => $cv ) { if ( (float) $cv <= 0 ) { continue; } $pv = (float) ( $pr['expenses_by_cat'][ $ck ] ?? 0 ); $dl = Lemomiz_FD_Insights::delta( $cv, $pv ); $cat_items[] = array( 'label' => $cats[ $ck ] ?? $ck, 'value' => (float) $cv, 'sub' => null === $dl ? 'جدید' : ( ( $dl >= 0 ? '+' : '−' ) . call_user_func( $fa, number_format( abs( $dl ), 0 ) ) . '٪' ) ); } usort( $cat_items, function ( $a, $b ) { return $b['value'] <=> $a['value']; } ); $sales = Lemomiz_FD_WooCommerce_Reader::get_month_sales( $jy, $jm ); $pay = array(); foreach ( (array) $sales['orders'] as $o ) { $k = $o['payment_title'] ? $o['payment_title'] : 'نامشخص'; $pay[ $k ] = ( $pay[ $k ] ?? 0 ) + (float) $o['total']; } arsort( $pay ); $pay_items = array(); foreach ( $pay as $k => $v ) { $pay_items[] = array( 'label' => $k, 'value' => $v ); } $prod_rev = (array) $sales['product_rev']; arsort( $prod_rev ); $prod_items = array(); foreach ( array_slice( $prod_rev, 0, 8, true ) as $pid => $v ) { $prod_items[] = array( 'label' => Lemomiz_FD_WooCommerce_Reader::product_name( $pid ), 'value' => (float) $v, 'sub' => call_user_func( $fa, (int) ( $sales['product_qty'][ $pid ] ?? 0 ) ) . ' عدد', 'color' => '#4f46e5' ); } $inst = (float) $r['installment_sales']; $cash = max( 0.0, (float) $r['revenue'] - $inst ); $cash_pct = (float) $r['revenue'] > 0 ? $cash / (float) $r['revenue'] * 100 : 0; $gw = array( 'expected' => 0.0, 'actual' => 0.0, 'fee' => 0.0, 'extra' => 0.0, 'diff' => 0.0, 'overdue' => 0.0 ); if ( class_exists( 'Lemomiz_FD_Gateway' ) ) { $mc = Lemomiz_FD_Gateway::month_cash( $jy, $jm ); $gw['expected'] = (float) $mc['installment_due']; $gw['actual'] = (float) $mc['actual_received']; $gw['extra'] = (float) Lemomiz_FD_Gateway::settlement_extra_fee_month( $jy, $jm ); $gw['diff'] = (float) Lemomiz_FD_Gateway::settlement_difference_month( $jy, $jm ); $gw['overdue'] = (float) Lemomiz_FD_Gateway::overdue_receivables(); foreach ( Lemomiz_FD_Gateway::monthly_aggregate( $jy, $jm ) as $ag ) { $gw['fee'] += (float) $ag['fee_amount']; } } $recv_pct = $gw['expected'] > 0 ? min( 100, $gw['actual'] / $gw['expected'] * 100 ) : 0; ?>
	<?php
 $trend = array( 'labels' => array(), 'revenue' => array(), 'cost' => array(), 'profit' => array(), 'margin' => array(), 'orders' => array(), 'dist' => array() ); foreach ( Lemomiz_FD_Insights::months_back( $jy, $jm, 6 ) as $tm ) { $tn = Lemomiz_FD_Insights::month_numbers( $tm[0], $tm[1] ); $trend['labels'][] = $tn['label']; $trend['revenue'][] = round( $tn['revenue'] ); $trend['cost'][] = round( $tn['cost'] ); $trend['profit'][] = round( $tn['profit'] ); $trend['margin'][] = null === $tn['margin'] ? 0 : round( $tn['margin'], 1 ); $trend['orders'][] = (int) $tn['orders']; $trend['dist'][] = round( (float) $tn['report']['distributable'] ); } $tone = function ( $delta, $invert = false ) { if ( null === $delta || abs( $delta ) < 1 ) { return 'neutral'; } return ( $delta > 0 xor $invert ) ? 'good' : 'bad'; }; $sgn = function ( $v ) { return ( (float) $v < 0 ? '−' : '' ) . Lemomiz_FD_Jalali::money( abs( (float) $v ) ); }; $d_rev = Lemomiz_FD_Insights::delta( $now['revenue'], $prev['revenue'] ); $d_prof = Lemomiz_FD_Insights::delta( $now['profit'], $prev['profit'] ); $d_cost = Lemomiz_FD_Insights::delta( $now['cost'], $prev['cost'] ); $d_mg = ( null !== $now['margin'] && null !== $prev['margin'] ) ? $now['margin'] - $prev['margin'] : null; $d_dist = Lemomiz_FD_Insights::delta( $r['distributable'], $pr['distributable'] ); $d_ord = Lemomiz_FD_Insights::delta( $now['orders'], $prev['orders'] ); ?>
	<section class="lmz-dash-kpis lmz-report-kpis" aria-label="شاخص‌های ماه">
		<div class="lmz-kpi-hero is-brand">
			<span class="lmz-kpi-hero-top"><span class="lmz-kpi-dot" aria-hidden="true"><?php echo Lemomiz_FD_UI::icon( 'bag', 18 ); ?></span><span class="lmz-kpi-t">درآمد ماه</span></span>
			<b class="lmz-kpi-big"><?php echo esc_html( $sgn( $now['revenue'] ) ); ?></b><small class="lmz-kpi-cur"><?php echo esc_html( $cur ); ?></small>
			<span class="lmz-kpi-foot"><?php echo Lemomiz_FD_UI::delta( $d_rev ); ?><?php echo Lemomiz_FD_UI::sparkline( $trend['revenue'], $tone( $d_rev ), 120, 40 ); ?></span>
			<span class="lmz-kpi-cmp">ماه قبل: <?php echo esc_html( $mil( $prev['revenue'] ) ); ?></span>
		</div>
		<div class="lmz-kpi-hero <?php echo $now['profit'] < 0 ? 'is-bad' : 'is-good'; ?>">
			<span class="lmz-kpi-hero-top"><span class="lmz-kpi-dot" aria-hidden="true"><?php echo Lemomiz_FD_UI::icon( 'wallet', 18 ); ?></span><span class="lmz-kpi-t">سود خالص ماه <?php echo Lemomiz_FD_UI::info( 'درآمد − هزینه‌های محقق‌شده − حقوق تعلق‌گرفته − اقساط سررسید ماه' ); ?></span></span>
			<b class="lmz-kpi-big"><?php echo esc_html( $sgn( $now['profit'] ) ); ?></b><small class="lmz-kpi-cur"><?php echo esc_html( $cur ); ?></small>
			<span class="lmz-kpi-foot"><?php echo Lemomiz_FD_UI::delta( $d_prof ); ?><?php echo Lemomiz_FD_UI::sparkline( $trend['profit'], $tone( $d_prof ), 120, 40 ); ?></span>
			<span class="lmz-kpi-cmp">ماه قبل: <?php echo esc_html( $mil( $prev['profit'] ) ); ?></span>
		</div>
		<div class="lmz-kpi-minis">
			<div class="lmz-kpi-mini">
				<span class="lmz-kpi-t">هزینه‌ی کل <?php echo Lemomiz_FD_UI::info( 'هزینه‌های محقق‌شده + حقوق تعلق‌گرفته + اقساط سررسید ماه' ); ?></span>
				<span class="lmz-kpi-line"><b><?php echo esc_html( $mil( $now['cost'] ) ); ?></b><?php echo Lemomiz_FD_UI::sparkline( $trend['cost'], $tone( $d_cost, true ), 64, 24 ); ?></span>
				<?php echo Lemomiz_FD_UI::delta( $d_cost, true ); ?>
			</div>
			<div class="lmz-kpi-mini">
				<span class="lmz-kpi-t">حاشیه سود</span>
				<span class="lmz-kpi-line"><b><?php echo esc_html( $pctf( $now['margin'] ) ); ?></b><?php echo Lemomiz_FD_UI::sparkline( $trend['margin'], $tone( $d_mg ), 64, 24 ); ?></span>
				<?php echo Lemomiz_FD_UI::delta( $d_mg, false, true ); ?>
			</div>
			<div class="lmz-kpi-mini">
				<span class="lmz-kpi-t">سود قابل تقسیم <?php echo Lemomiz_FD_UI::info( 'سود بعد از تعهدات منهای ذخایر؛ مبنای محاسبه: ' . ( $basis_cash ? 'دریافت نقدی واقعی' : 'فروش ثبت‌شده' ) ); ?></span>
				<span class="lmz-kpi-line"><b class="<?php echo $r['distributable'] < 0 ? 'lmz-neg' : ''; ?>"><?php echo esc_html( ( $r['distributable'] < 0 ? '−' : '' ) . $mil( abs( $r['distributable'] ) ) ); ?></b><?php echo Lemomiz_FD_UI::sparkline( $trend['dist'], $tone( $d_dist ), 64, 24 ); ?></span>
				<?php echo Lemomiz_FD_UI::delta( $d_dist ); ?>
			</div>
			<div class="lmz-kpi-mini">
				<span class="lmz-kpi-t">تعداد سفارش‌ها</span>
				<span class="lmz-kpi-line"><b><?php echo esc_html( Lemomiz_FD_Jalali::money( $now['orders'] ) ); ?></b><?php echo Lemomiz_FD_UI::sparkline( $trend['orders'], $tone( $d_ord ), 64, 24 ); ?></span>
				<?php echo Lemomiz_FD_UI::delta( $d_ord ); ?>
			</div>
		</div>
	</section>

	<div class="lmz-report-grid">
		<section class="lmz-dcard lmz-span-7" aria-labelledby="lmz-tr-t">
			<header class="lmz-dcard-head"><div><h3 id="lmz-tr-t">روند شش ماه اخیر</h3><p class="lmz-dcard-sub">درآمد و هزینه‌ی هر ماه و سود خالص آن، تا <?php echo esc_html( Lemomiz_FD_Jalali::$months[ (int) $jm ] . ' ' . call_user_func( $fa, $jy ) ); ?></p></div></header>
			<div class="lmz-chart-box lmz-trend-box">
				<canvas role="img" aria-label="نمودار درآمد، هزینه و سود شش ماه اخیر" data-lmz-chart="<?php echo esc_attr( wp_json_encode( array( 'type' => 'bar', 'labels' => $trend['labels'], 'currency' => $cur, 'datasets' => array( array( 'label' => 'درآمد', 'data' => $trend['revenue'], 'color' => '#4f46e5' ), array( 'label' => 'هزینه', 'data' => $trend['cost'], 'color' => '#dc2626' ), array( 'label' => 'سود خالص', 'data' => $trend['profit'], 'color' => '#16a34a', 'type' => 'line' ) ) ) ) ); ?>"></canvas>
			</div>
		</section>

		<section class="lmz-dcard lmz-span-5" aria-labelledby="lmz-cat-t">
			<header class="lmz-dcard-head"><h3 id="lmz-cat-t">هزینه‌ها به تفکیک دسته</h3><span class="lmz-dcard-meta">جمع <?php echo esc_html( $mil( array_sum( (array) $r['expenses_by_cat'] ) ) ); ?></span></header>
			<?php echo Lemomiz_FD_UI::bar_list( $cat_items, array( 'empty' => 'هزینه‌ای در این ماه ثبت نشده است.' ) ); ?>
			<p class="lmz-dcard-foot">عدد کوچک کنار هر دسته، تغییر نسبت به ماه قبل است.</p>
		</section>

		<section class="lmz-dcard lmz-span-4" aria-labelledby="lmz-mix-t">
			<header class="lmz-dcard-head"><h3 id="lmz-mix-t">ترکیب فروش</h3><span class="lmz-dcard-meta"><?php echo esc_html( call_user_func( $fa, (int) $r['order_count'] ) ); ?> سفارش</span></header>
			<div class="lmz-split">
				<div class="lmz-split-bar" role="img" aria-label="<?php echo esc_attr( 'نقدی ' . round( $cash_pct ) . ' درصد' ); ?>"><span style="flex:<?php echo esc_attr( max( 0.001, $cash ) ); ?>" class="is-a"></span><span style="flex:<?php echo esc_attr( max( 0.001, $inst ) ); ?>" class="is-b"></span></div>
				<div class="lmz-split-legend">
					<span><i class="is-a"></i>نقدی <b><?php echo esc_html( $mil( $cash ) ); ?></b> <small><?php echo esc_html( call_user_func( $fa, round( $cash_pct ) ) ); ?>٪</small></span>
					<span><i class="is-b"></i>قسطی <b><?php echo esc_html( $mil( $inst ) ); ?></b> <small><?php echo esc_html( call_user_func( $fa, round( 100 - $cash_pct ) ) ); ?>٪</small></span>
				</div>
			</div>
			<h4 class="lmz-dcard-h4">روش‌های پرداخت</h4>
			<?php echo Lemomiz_FD_UI::bar_list( $pay_items, array( 'empty' => 'فروشی ثبت نشده است.' ) ); ?>
		</section>

		<section class="lmz-dcard lmz-span-4" aria-labelledby="lmz-rc-t">
			<header class="lmz-dcard-head"><h3 id="lmz-rc-t">وصول اقساط و تسویه‌ها</h3></header>
			<div class="lmz-bullet">
				<div class="lmz-bullet-top"><span>دریافت واقعی از سررسیدهای ماه</span><b><?php echo esc_html( call_user_func( $fa, round( $recv_pct ) ) ); ?>٪</b></div>
				<div class="lmz-bullet-track"><span style="width:<?php echo esc_attr( round( $recv_pct, 1 ) ); ?>%"></span></div>
				<div class="lmz-bullet-foot"><span>دریافت‌شده <?php echo esc_html( $mil( $gw['actual'] ) ); ?></span><span>مورد انتظار <?php echo esc_html( $mil( $gw['expected'] ) ); ?></span></div>
			</div>
			<ul class="lmz-kv-list is-plain">
				<li><span>کارمزد درگاه‌ها</span><b><?php echo esc_html( $mil( $gw['fee'] ) ); ?></b></li>
				<li><span>کسورات اضافه</span><b><?php echo esc_html( $mil( $gw['extra'] ) ); ?></b></li>
				<li class="<?php echo $gw['diff'] < 0 ? 'is-warn' : ''; ?>"><span>اختلاف تسویه‌ها</span><b><?php echo abs( $gw['diff'] ) < 0.5 ? '-' : esc_html( ( $gw['diff'] < 0 ? '−' : '+' ) . $mil( abs( $gw['diff'] ) ) ); ?></b></li>
				<li><span>مطالبات آینده</span><b><?php echo esc_html( $mil( $r['future_receivables'] ) ); ?></b></li>
				<li class="<?php echo $gw['overdue'] > 0.5 ? 'is-warn' : ''; ?>"><span>اقساط عقب‌افتاده</span><b><?php echo esc_html( $mil( $gw['overdue'] ) ); ?></b></li>
			</ul>
		</section>

		<section class="lmz-dcard lmz-span-4" aria-labelledby="lmz-pr-t">
			<header class="lmz-dcard-head"><h3 id="lmz-pr-t">فروش محصولات</h3><a class="lmz-dcard-link" href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'products' ) ); ?>">محصولات</a></header>
			<?php echo Lemomiz_FD_UI::bar_list( $prod_items, array( 'empty' => 'فروشی ثبت نشده است.' ) ); ?>
		</section>

		<section class="lmz-dcard lmz-span-12" aria-labelledby="lmz-rs-t">
			<header class="lmz-dcard-head"><h3 id="lmz-rs-t">ذخایر</h3><span class="lmz-dcard-meta">مانده تا پایان ماه <?php echo esc_html( $mil( $rs['production']['balance'] + $rs['rnd']['balance'] + $rs['growth']['balance'] ) ); ?></span></header>
			<div class="lmz-res-grid">
				<?php foreach ( array( 'production' => array( 'تولید مجدد', '#4f46e5' ), 'rnd' => array( 'تحقیق و توسعه', '#14b8a6' ), 'growth' => array( 'رشد کسب‌وکار', '#d97706' ) ) as $rk => $rl ) : $b = (float) $rs[ $rk ]['balance']; $c = (float) $rs[ $rk ]['created_month']; $sp = (float) $rs[ $rk ]['spent_month']; ?>
					<div class="lmz-res-item">
						<span class="lmz-res-name"><i style="background:<?php echo esc_attr( $rl[1] ); ?>"></i><?php echo esc_html( $rl[0] ); ?></span>
						<b><?php echo esc_html( $money( $b ) ); ?></b>
						<span class="lmz-res-io"><span class="lmz-pos">+<?php echo esc_html( $mil( $c ) ); ?></span> ساخته شد · <span class="<?php echo $sp > 0 ? 'lmz-neg' : ''; ?>">−<?php echo esc_html( $mil( $sp ) ); ?></span> مصرف</span>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	</div>

	<details class="lmz-dcard lmz-statement">
		<summary><h3>صورت سود و زیان کامل</h3><span class="lmz-dcard-meta">برای حسابدار</span></summary>
		<div class="lmz-table-scroll">
		<table class="lmz-table lmz-stmt">
			<thead><tr><th>شرح</th><th class="lmz-right"><?php echo esc_html( Lemomiz_FD_Jalali::$months[ (int) $jm ] ); ?></th><th class="lmz-right"><?php echo esc_html( Lemomiz_FD_Jalali::$months[ (int) $pm_ ] ); ?></th><th class="lmz-right">تغییر</th></tr></thead>
			<tbody>
			<?php
 $lines = array( array( 'درآمد کل (' . call_user_func( $fa, $r['order_count'] ) . ' سفارش)', 'revenue', '' ), array( 'دریافت نقدی ماه', 'cash_receipt', '' ), array( 'هزینه‌های مستقیم', 'direct_costs', 'inv' ), array( 'سود ناخالص', 'gross_profit', 'total' ), array( 'هزینه‌های عملیاتی', 'operating_costs', 'inv' ), array( 'حقوق پرسنل', 'personnel_salaries', 'inv' ), array( 'سود عملیاتی', 'operating_profit', 'total' ), array( 'تعهدات و اقساط', 'loan_repay', 'inv' ), array( 'ذخایر ایجادشده', 'reserves_total', '' ), array( 'سود قابل تقسیم', 'distributable', 'total' ), ); foreach ( $lines as $ln ) : $a = (float) $r[ $ln[1] ]; $bv = (float) $pr[ $ln[1] ]; ?>
				<tr class="<?php echo 'total' === $ln[2] ? 'lmz-row-total' : ''; ?>">
					<td><?php echo esc_html( $ln[0] ); ?></td>
					<td class="lmz-right"><?php echo esc_html( $money( $a ) ); ?></td>
					<td class="lmz-right lmz-muted"><?php echo esc_html( $money( $bv ) ); ?></td>
					<td class="lmz-right"><?php echo Lemomiz_FD_UI::delta( Lemomiz_FD_Insights::delta( $a, $bv ), 'inv' === $ln[2], false, '' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	</details>

<?php else : $annual = Lemomiz_FD_Calculator::annual_report( $jy, ! empty( $ctx['refresh'] ) ); $last = Lemomiz_FD_Calculator::annual_report( $jy - 1 ); $sum = $annual['sum']; $ls = $last['sum']; $ars = $annual['reserve_status']; $yr = Lemomiz_FD_Jalali::shamsi_year_range( $jy ); $ystart = substr( $yr['start'], 0, 10 ); $yend = substr( $yr['end'], 0, 10 ); $ysales = Lemomiz_FD_WooCommerce_Reader::get_range_sales( $ystart, $yend ); $ym = ( (float) $sum['revenue'] > 0 ) ? (float) $sum['profit_after_loan'] / (float) $sum['revenue'] * 100 : null; $lm = ( (float) $ls['revenue'] > 0 ) ? (float) $ls['profit_after_loan'] / (float) $ls['revenue'] * 100 : null; $cmp = 'نسبت به سال قبل'; $prod_rev = (array) $ysales['product_rev']; arsort( $prod_rev ); $prod_items = array(); foreach ( array_slice( $prod_rev, 0, 10, true ) as $pid => $v ) { $prod_items[] = array( 'label' => Lemomiz_FD_WooCommerce_Reader::product_name( $pid ), 'value' => (float) $v, 'sub' => call_user_func( $fa, (int) ( $ysales['product_qty'][ $pid ] ?? 0 ) ) . ' عدد', 'color' => '#4f46e5' ); } $pay = array(); foreach ( (array) $ysales['orders'] as $o ) { $k = $o['payment_title'] ? $o['payment_title'] : 'نامشخص'; $pay[ $k ] = ( $pay[ $k ] ?? 0 ) + (float) $o['total']; } arsort( $pay ); $pay_items = array(); foreach ( $pay as $k => $v ) { $pay_items[] = array( 'label' => $k, 'value' => $v ); } $cat_items = array(); foreach ( (array) $annual['by_category'] as $ck => $cv ) { if ( (float) $cv > 0 ) { $cat_items[] = array( 'label' => $cats[ $ck ] ?? $ck, 'value' => (float) $cv ); } } usort( $cat_items, function ( $a, $b ) { return $b['value'] <=> $a['value']; } ); $cust = Lemomiz_FD_Customers::analyze( 0, array( 'from' => $ystart, 'to' => $yend ), ! empty( $ctx['refresh'] ) ); $top_customers = array_slice( (array) $cust['customers'], 0, 10 ); list( $cy_, $cm_ ) = Lemomiz_FD_Jalali::current_shamsi(); $rows = array(); foreach ( $annual['chart'] as $c ) { $future = (int) $jy === (int) $cy_ && (int) $c['jm'] > (int) $cm_; $rows[] = array( 'label' => $c['label'], 'rev' => (float) $c['revenue'], 'exp' => (float) $c['expense'], 'profit' => (float) $c['profit'], 'cash' => (float) $c['cash'], 'margin' => (float) $c['revenue'] > 0 ? (float) $c['profit'] / (float) $c['revenue'] * 100 : null, 'future' => $future, ); } $mx = array( 'rev' => max( 1, max( array_column( $rows, 'rev' ) ?: array( 0 ) ) ), 'exp' => max( 1, max( array_column( $rows, 'exp' ) ?: array( 0 ) ) ), 'profit' => max( 1, max( array_map( 'abs', array_column( $rows, 'profit' ) ) ?: array( 0 ) ) ), ); $trend = array( 'type' => 'bar', 'currency' => $cur, 'labels' => array_column( $rows, 'label' ), 'datasets' => array( array( 'label' => 'درآمد', 'data' => array_map( 'round', array_column( $rows, 'rev' ) ), 'color' => '#4f46e5' ), array( 'label' => 'هزینه', 'data' => array_map( 'round', array_column( $rows, 'exp' ) ), 'color' => '#fda4af' ), array( 'label' => 'سود', 'data' => array_map( 'round', array_column( $rows, 'profit' ) ), 'color' => '#16a34a', 'type' => 'line' ), ), ); $res_chart = array( 'type' => 'bar', 'stacked' => true, 'currency' => $cur, 'labels' => array(), 'datasets' => array(), ); $rp = array(); $rr = array(); $rg = array(); for ( $rm = 1; $rm <= 12; $rm++ ) { if ( (int) $jy === (int) $cy_ && $rm > (int) $cm_ ) { continue; } $mr = Lemomiz_FD_Calculator::monthly_report( $jy, $rm ); $res_chart['labels'][] = Lemomiz_FD_Jalali::$months[ $rm ]; $rp[] = round( (float) $mr['reserve_created']['production'] ); $rr[] = round( (float) $mr['reserve_created']['rnd'] ); $rg[] = round( (float) $mr['reserve_created']['growth'] ); } $res_chart['datasets'] = array( array( 'label' => 'تولید مجدد', 'data' => $rp, 'color' => '#4f46e5' ), array( 'label' => 'تحقیق و توسعه', 'data' => $rr, 'color' => '#14b8a6' ), array( 'label' => 'رشد', 'data' => $rg, 'color' => '#d97706' ), ); ?>
	<div class="lmz-rkpis">
		<?php
 echo $kpi( 'درآمد سال', $mil( $sum['revenue'] ), Lemomiz_FD_UI::delta( Lemomiz_FD_Insights::delta( $sum['revenue'], $ls['revenue'] ), false, false, $cmp ), false, 'is-brand' ); echo $kpi( 'هزینه‌ی کل سال', $mil( $sum['expense_total'] ), Lemomiz_FD_UI::delta( Lemomiz_FD_Insights::delta( $sum['expense_total'], $ls['expense_total'] ), true, false, $cmp ) ); echo $kpi( 'سود سال', $mil( $sum['profit_after_loan'] ), Lemomiz_FD_UI::delta( Lemomiz_FD_Insights::delta( $sum['profit_after_loan'], $ls['profit_after_loan'] ), false, false, $cmp ), false, (float) $sum['profit_after_loan'] < 0 ? 'is-bad' : 'is-good', 'سود بعد از حقوق و تعهدات' ); echo $kpi( 'حاشیه سود', $pctf( $ym ), Lemomiz_FD_UI::delta( null !== $ym && null !== $lm ? $ym - $lm : null, false, true, $cmp ) ); echo $kpi( 'دریافت نقدی سال', $mil( $sum['cash_receipt'] ), Lemomiz_FD_UI::delta( Lemomiz_FD_Insights::delta( $sum['cash_receipt'], $ls['cash_receipt'] ), false, false, $cmp ) ); ?>
	</div>

	<div class="lmz-report-grid">
		<section class="lmz-dcard lmz-span-12" aria-labelledby="lmz-tr-t">
			<header class="lmz-dcard-head"><div><h3 id="lmz-tr-t">روند ماه‌به‌ماه</h3><p class="lmz-dcard-sub">ستون‌ها درآمد و هزینه، خط سبز سود هر ماه.</p></div></header>
			<div class="lmz-chart-box lmz-chart-box-wide"><canvas data-lmz-chart="<?php echo esc_attr( wp_json_encode( $trend ) ); ?>" role="img" aria-label="نمودار روند ماهانه‌ی درآمد، هزینه و سود"></canvas></div>
		</section>

		<section class="lmz-dcard lmz-span-12" aria-labelledby="lmz-mx-t">
			<header class="lmz-dcard-head"><div><h3 id="lmz-mx-t">کارنامه‌ی ماه‌ها</h3><p class="lmz-dcard-sub">هرچه رنگ پررنگ‌تر، عدد آن ماه بزرگ‌تر است؛ برای پیدا کردن بهترین و ضعیف‌ترین ماه‌ها.</p></div></header>
			<div class="lmz-table-scroll">
			<table class="lmz-heat">
				<thead><tr><th>ماه</th><th>درآمد</th><th>هزینه</th><th>سود</th><th>حاشیه</th><th>دریافت نقدی</th></tr></thead>
				<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr class="<?php echo $row['future'] ? 'is-future' : ''; ?>">
						<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
						<td style="--h:<?php echo esc_attr( round( $row['rev'] / $mx['rev'], 3 ) ); ?>" class="is-rev"><?php echo $row['future'] ? '-' : esc_html( $mil( $row['rev'] ) ); ?></td>
						<td style="--h:<?php echo esc_attr( round( $row['exp'] / $mx['exp'], 3 ) ); ?>" class="is-exp"><?php echo $row['future'] ? '-' : esc_html( $mil( $row['exp'] ) ); ?></td>
						<td style="--h:<?php echo esc_attr( round( abs( $row['profit'] ) / $mx['profit'], 3 ) ); ?>" class="<?php echo $row['profit'] < 0 ? 'is-loss' : 'is-prof'; ?>"><?php echo $row['future'] ? '-' : esc_html( ( $row['profit'] < 0 ? '−' : '' ) . $mil( abs( $row['profit'] ) ) ); ?></td>
						<td><?php echo $row['future'] ? '-' : esc_html( $pctf( $row['margin'] ) ); ?></td>
						<td><?php echo $row['future'] ? '-' : esc_html( $mil( $row['cash'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot><tr><th>جمع سال</th><td><?php echo esc_html( $mil( $sum['revenue'] ) ); ?></td><td><?php echo esc_html( $mil( $sum['expense_total'] ) ); ?></td><td><?php echo esc_html( $mil( $sum['profit_after_loan'] ) ); ?></td><td><?php echo esc_html( $pctf( $ym ) ); ?></td><td><?php echo esc_html( $mil( $sum['cash_receipt'] ) ); ?></td></tr></tfoot>
			</table>
			</div>
		</section>

		<section class="lmz-dcard lmz-span-6" aria-labelledby="lmz-ac-t">
			<header class="lmz-dcard-head"><h3 id="lmz-ac-t">هزینه‌های سال به تفکیک دسته</h3><span class="lmz-dcard-meta">جمع <?php echo esc_html( $mil( array_sum( (array) $annual['by_category'] ) ) ); ?></span></header>
			<?php echo Lemomiz_FD_UI::bar_list( $cat_items, array( 'empty' => 'هزینه‌ای ثبت نشده است.' ) ); ?>
		</section>

		<section class="lmz-dcard lmz-span-6" aria-labelledby="lmz-ap-t">
			<header class="lmz-dcard-head"><h3 id="lmz-ap-t">پرفروش‌ترین محصولات سال</h3></header>
			<?php echo Lemomiz_FD_UI::bar_list( $prod_items, array( 'empty' => 'فروشی ثبت نشده است.' ) ); ?>
		</section>

		<section class="lmz-dcard lmz-span-5" aria-labelledby="lmz-apm-t">
			<header class="lmz-dcard-head"><h3 id="lmz-apm-t">روش‌های پرداخت</h3></header>
			<?php echo Lemomiz_FD_UI::bar_list( $pay_items, array( 'empty' => 'فروشی ثبت نشده است.' ) ); ?>
			<ul class="lmz-kv-list is-plain">
				<li><span>فروش قسطی سال</span><b><?php echo esc_html( $mil( $sum['installment_sales'] ) ); ?></b></li>
				<li><span>دریافت واقعی تسویه‌ها</span><b><?php echo esc_html( $mil( $sum['actual_received'] ?? 0 ) ); ?></b></li>
				<li><span>کسورات اضافه</span><b><?php echo esc_html( $mil( $sum['settlement_extra_fee'] ?? 0 ) ); ?></b></li>
				<li><span>مطالبات آینده</span><b><?php echo esc_html( $mil( $annual['future_receivables'] ?? 0 ) ); ?></b></li>
			</ul>
		</section>

		<section class="lmz-dcard lmz-span-7" aria-labelledby="lmz-acu-t">
			<header class="lmz-dcard-head"><h3 id="lmz-acu-t">مشتریان برتر سال</h3><a class="lmz-dcard-link" href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'customers' ) ); ?>">مشتریان</a></header>
			<?php if ( empty( $top_customers ) ) : ?>
				<p class="lmz-empty-line">داده‌ای موجود نیست.</p>
			<?php else : ?>
				<div class="lmz-table-scroll">
				<table class="lmz-ptable">
					<thead><tr><th>مشتری</th><th>سفارش</th><th>مجموع خرید</th></tr></thead>
					<tbody>
					<?php foreach ( $top_customers as $i => $c ) : ?>
						<tr><td><span class="lmz-rank"><?php echo esc_html( call_user_func( $fa, $i + 1 ) ); ?></span><?php echo esc_html( $c['name'] ? $c['name'] : $c['email'] ); ?></td><td><?php echo esc_html( call_user_func( $fa, $c['orders'] ) ); ?></td><td><?php echo esc_html( $mil( $c['revenue'] ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			<?php endif; ?>
		</section>

		<section class="lmz-dcard lmz-span-12" aria-labelledby="lmz-ars-t">
			<header class="lmz-dcard-head"><h3 id="lmz-ars-t">ذخایر سال</h3><span class="lmz-dcard-meta">مانده <?php echo esc_html( $mil( $ars['production']['balance'] + $ars['rnd']['balance'] + $ars['growth']['balance'] ) ); ?></span></header>
			<div class="lmz-res-grid">
				<?php foreach ( array( 'production' => array( 'تولید مجدد', '#4f46e5' ), 'rnd' => array( 'تحقیق و توسعه', '#14b8a6' ), 'growth' => array( 'رشد کسب‌وکار', '#d97706' ) ) as $rk => $rl ) : ?>
					<div class="lmz-res-item">
						<span class="lmz-res-name"><i style="background:<?php echo esc_attr( $rl[1] ); ?>"></i><?php echo esc_html( $rl[0] ); ?></span>
						<b><?php echo esc_html( $money( $ars[ $rk ]['balance'] ) ); ?></b>
						<span class="lmz-res-io"><span class="lmz-pos">+<?php echo esc_html( $mil( $ars[ $rk ]['created_year'] ) ); ?></span> ساخته شد · <span>−<?php echo esc_html( $mil( $ars[ $rk ]['spent_year'] ?? 0 ) ); ?></span> مصرف</span>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="lmz-chart-box lmz-chart-box-sm"><canvas data-lmz-chart="<?php echo esc_attr( wp_json_encode( $res_chart ) ); ?>" role="img" aria-label="نمودار ذخایر ماه‌به‌ماه"></canvas></div>
		</section>
	</div>
<?php endif; ?>
</div>

<!--lmz-shared:foot-->
<p class="lmz-note"><b>سود قابل تقسیم</b> = سود بعد از حقوق و تعهدات منهای ذخایر. ذخایر درصدی از سود مثبت‌اند و درصدشان در «تنظیمات › ذخایر ماهانه» تعیین می‌شود. مبنای درآمد (دریافت نقدی یا فروش ثبت‌شده) هم در تنظیمات عمومی است.</p>
<!--/lmz-shared-->
