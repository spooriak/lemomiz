<?php
if (!defined('ABSPATH')) {
	exit();
}
$fa = ['Lemomiz_FD_Jalali', 'to_persian_digits'];
?>
<section class="lmz-dcard lmz-dash-stock" aria-labelledby="lmz-st-t">
	<header class="lmz-dcard-head"><h3 id="lmz-st-t">موجودی رو به اتمام</h3><a class="lmz-dcard-link" href="<?php echo esc_url(
 	Lemomiz_FD_Admin_App::view_url('products')
 ); ?>"><?php echo $d['stock_n'] > count($d['stock'])
	? esc_html('همه (' . call_user_func($fa, $d['stock_n']) . ')')
	: 'محصولات'; ?></a></header>
	<?php if (empty($d['stock'])): ?>
		<p class="lmz-empty-line is-good"><?php echo Lemomiz_FD_UI::icon(
  	'check-circle',
  	16
  ); ?> موجودی همه‌ی محصولات بالاتر از حداقل است.</p>
	<?php else: ?>
		<ul class="lmz-stock-list">
			<?php foreach ($d['stock'] as $s):

   	$stk = (int) $s['stock'];
   	$thr = max(1, (int) $s['threshold']);
   	$out = $stk <= 0;
   	?>
				<li>
					<span class="lmz-stock-name"><?php echo esc_html($s['name']); ?></span>
					<span class="lmz-stock-bar"><i style="width:<?php echo esc_attr(
     	max(4, min(100, round(($stk / $thr) * 100)))
     ); ?>%"></i></span>
					<span class="lmz-stock-n"><b><?php echo esc_html(call_user_func($fa, $stk)); ?></b> از <?php echo esc_html(
	call_user_func($fa, $thr)
); ?></span>
					<span class="lmz-tag <?php echo $out ? 'is-bad' : 'is-warn'; ?>"><?php echo $out ? 'ناموجود' : 'کم'; ?></span>
				</li>
			<?php
   endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
