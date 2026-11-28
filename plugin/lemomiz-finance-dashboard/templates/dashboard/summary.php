<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $g = $d['growth']; $h = $d['health']; $rs = $d['reserves']; $fa = array( 'Lemomiz_FD_Jalali', 'to_persian_digits' ); $hp = array( 'growth' => 'رشد فروش', 'profit' => 'سودآوری', 'cash' => 'جریان نقدی', 'rcv' => 'مطالبات', 'debt' => 'بدهی‌ها' ); $htone = $h['score'] >= 65 ? 'good' : ( $h['score'] >= 45 ? 'warn' : 'bad' ); ?>
<div class="lmz-dcard lmz-dash-growth lmz-clickable" data-href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'sales', $d['jy'], $d['jm'] ) ); ?>">
	<a class="lmz-card-go" href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'sales', $d['jy'], $d['jm'] ) ); ?>" aria-label="جزئیات" title="جزئیات"><?php echo Lemomiz_FD_UI::icon( 'arrow-left', 14 ); ?></a>
	<header class="lmz-dcard-head"><h3>رشد فروش</h3></header>
	<?php if ( null === $g['pct'] ) : ?>
		<b class="lmz-growth-big is-flat">-</b>
		<small class="lmz-dcard-sub">ماه قبل فروشی برای مقایسه نیست.</small>
	<?php else : ?>
		<b class="lmz-growth-big <?php echo $g['pct'] >= 0 ? 'is-up' : 'is-down'; ?>"><?php echo esc_html( call_user_func( $fa, number_format( abs( $g['pct'] ), 1 ) ) . '٪' ); ?> <?php echo $g['pct'] >= 0 ? '↑' : '↓'; ?></b>
	<?php endif; ?>
	<dl class="lmz-mini-dl">
		<div><dt>دوره‌ی قبل</dt><dd><?php echo esc_html( Lemomiz_FD_UI::millions_label( $g['prev'] ) ); ?></dd></div>
		<div><dt>دوره‌ی جاری</dt><dd><?php echo esc_html( Lemomiz_FD_UI::millions_label( $g['now'] ) ); ?></dd></div>
	</dl>
</div>

<section class="lmz-dcard lmz-dash-health" aria-labelledby="lmz-hl-t">
	<header class="lmz-dcard-head"><h3 id="lmz-hl-t">سلامت کسب‌وکار <?php echo Lemomiz_FD_UI::info( 'خلاصه‌ای ۱۰۰ امتیازی از پنج معیار: رشد فروش، حاشیه سود، جریان نقدی ماه، سهم مطالبات سررسید گذشته و نسبت بدهی‌ها به میانگین فروش سه ماه. فقط برای نگاه سریع است.' ); ?></h3></header>
	<div class="lmz-health">
		<div class="lmz-health-score is-<?php echo esc_attr( $htone ); ?>">
			<?php echo Lemomiz_FD_UI::ring( $h['score'], call_user_func( $fa, $h['score'] ), 'از ۱۰۰', 104 ); ?>
			<span class="lmz-tag is-<?php echo esc_attr( $htone ); ?>"><?php echo esc_html( $h['label'] ); ?></span>
		</div>
		<ul class="lmz-health-parts">
			<?php foreach ( $hp as $hk => $hl ) : $v = (int) $h['parts'][ $hk ]; ?>
				<li><span><?php echo esc_html( $hl ); ?></span><span class="lmz-hbar"><i class="<?php echo $v >= 15 ? 'is-good' : ( $v >= 9 ? 'is-warn' : 'is-bad' ); ?>" style="width:<?php echo esc_attr( $v * 5 ); ?>%"></i></span><b><?php echo esc_html( call_user_func( $fa, $v ) ); ?></b></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<?php if ( $rs['total'] < 0.5 ) : ?>
<section class="lmz-dcard lmz-dash-res is-compact" aria-label="ذخایر">
	<header class="lmz-dcard-head"><h3>ذخایر ماه</h3></header>
	<p class="lmz-empty-line">این ماه ذخیره‌ای ساخته نشد؛ ذخایر از سود مثبت بعد از تعهدات ساخته می‌شوند.</p>
</section>
<?php else : ?>
<div class="lmz-dcard lmz-dash-res lmz-clickable" data-href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'report', $d['jy'], $d['jm'] ) ); ?>">
	<a class="lmz-card-go" href="<?php echo esc_url( Lemomiz_FD_Admin_App::view_url( 'report', $d['jy'], $d['jm'] ) ); ?>" aria-label="جزئیات" title="جزئیات"><?php echo Lemomiz_FD_UI::icon( 'arrow-left', 14 ); ?></a>
	<header class="lmz-dcard-head"><h3>ذخایر ماه</h3><span class="lmz-dcard-meta">مجموع <?php echo esc_html( Lemomiz_FD_UI::millions_label( $rs['total'] ) ); ?></span></header>
	<?php
 echo Lemomiz_FD_UI::bar_list( array( array( 'label' => 'تولید مجدد', 'value' => $rs['production'], 'color' => '#4f46e5' ), array( 'label' => 'تحقیق و توسعه', 'value' => $rs['rnd'], 'color' => '#14b8a6' ), array( 'label' => 'رشد کسب‌وکار', 'value' => $rs['growth'], 'color' => '#d97706' ), ) ); ?>
</div>
<?php endif; ?>
