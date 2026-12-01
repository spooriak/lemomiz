<?php
if (!defined('ABSPATH')) {
	exit();
}
$pm = function ($v) {
	return Lemomiz_FD_Jalali::money($v);
};
$pctf = function ($price, $cost) {
	$price = (float) $price;
	return $price > 0 ? (($price - $cost) / $price) * 100 : 0;
};
$cost_cell = function ($pid, $vid, $c, $is_general) use ($eye_json, $pm) {
	$h =
		'<span class="lmz-cost-val">' .
		($c > 0 ? esc_html($pm($c)) : '<span class="lmz-muted">ثبت نشده</span>') .
		($c > 0 && $is_general ? ' <span class="lmz-muted lmz-tiny" title="از هزینه‌ی کلی محصول">(کلی)</span>' : '') .
		'</span>';
	$h .=
		'<button type="button" class="lmz-icon-btn lmz-pcost-open" data-json="' .
		esc_attr($eye_json($pid, $vid)) .
		'" aria-label="ویرایش هزینه‌ی تولید" title="ویرایش هزینه‌ی تولید">' .
		Lemomiz_FD_UI::icon('edit', 14) .
		'</button>';
	return $h;
};
$pct_chip = function ($pct) {
	return '<span class="lmz-chip ' .
		($pct >= 0 ? 'lmz-chip-good' : 'lmz-chip-danger') .
		'">' .
		esc_html(Lemomiz_FD_Jalali::to_persian_digits(number_format($pct, 1))) .
		'٪</span>';
};
?>
<div class="lmz-pview" data-pview="list">
<div class="lmz-table-scroll">
<table class="lmz-table lmz-prod-table">
	<thead>
		<tr><th class="lmz-sel-col"><input type="checkbox" class="lmz-pc-all" aria-label="انتخاب همه‌ی محصولات این صفحه"></th><th>محصول</th><th>قیمت</th><th>موجودی</th><th>هزینه تولید واحد</th><th>مبلغ سود</th><th>درصد سود</th><th></th></tr>
	</thead>
	<tbody>
	<?php foreach ($data['items'] as $p):

 	$pid = (int) $p['product_id'];
 	$is_var = 'variable' === $p['type'] && !empty($p['variations']);
 	$cost = $unit_cost($pid);
 	$links =
 		'<a class="lmz-icon-btn" href="' .
 		esc_url($p['permalink']) .
 		'" target="_blank" rel="noopener" title="مشاهده در سایت" aria-label="مشاهده در سایت">' .
 		Lemomiz_FD_UI::icon('external', 14) .
 		'</a>' .
 		($p['edit_link']
 			? '<a class="lmz-icon-btn" href="' .
 				esc_url($p['edit_link']) .
 				'" target="_blank" rel="noopener" title="ویرایش در ووکامرس" aria-label="ویرایش در ووکامرس">' .
 				Lemomiz_FD_UI::icon('settings', 14) .
 				'</a>'
 			: '');
 	$thumb = $p['image']
 		? '<img class="lmz-prod-thumb" src="' . esc_url($p['image']) . '" alt="">'
 		: '<span class="lmz-prod-thumb lmz-prod-thumb-empty">' . Lemomiz_FD_UI::icon('package', 18) . '</span>';
 	if ($is_var):

 		$prices = array_map(function ($v) {
 			return (float) $v['price'];
 		}, $p['variations']);
 		$stock = 0;
 		$has_st = false;
 		foreach ($p['variations'] as $v) {
 			if (null !== $v['stock']) {
 				$stock += (int) $v['stock'];
 				$has_st = true;
 			}
 		}
 		?>
			<tr class="lmz-prod-parent">
				<td class="lmz-sel-col"><input type="checkbox" class="lmz-pc-parent" data-pid="<?php echo esc_attr(
    	$pid
    ); ?>" aria-label="انتخاب همه‌ی تنوع‌های <?php echo esc_attr(wp_strip_all_tags($p['name'])); ?>"></td>
				<td><span class="lmz-prod-cell"><?php echo $thumb; ?><span><b><?php echo esc_html(
	$p['name']
); ?></b><small><?php echo esc_html(
	Lemomiz_FD_Jalali::to_persian_digits(count($p['variations']))
); ?> تنوع</small></span></span></td>
				<td><?php echo esc_html(
    	min($prices) === max($prices) ? $pm(min($prices)) : $pm(min($prices)) . ' – ' . $pm(max($prices))
    ); ?></td>
				<td><?php echo $has_st ? esc_html(Lemomiz_FD_Jalali::to_persian_digits($stock)) : '-'; ?></td>
				<td class="lmz-cost-line"><?php echo $cost_cell($pid, 0, $cost, false); ?></td>
				<td colspan="2" class="lmz-muted" title="سود هر تنوع در ردیف خودش">-</td>
				<td class="lmz-actions"><?php echo $links; ?></td>
			</tr>
			<?php foreach ($p['variations'] as $v):

   	$vid = (int) $v['id'];
   	$vc = $var_cost($vid, $pid);
   	$profit = (float) $v['price'] - $vc;
   	?>
				<tr class="lmz-prod-var">
					<td class="lmz-sel-col"><input type="checkbox" class="lmz-pc-sel" value="<?php echo esc_attr(
     	$pid . ':' . $vid
     ); ?>" data-parent="<?php echo esc_attr($pid); ?>" aria-label="انتخاب <?php echo esc_attr(
	wp_strip_all_tags($v['name'])
); ?>"></td>
					<td><span class="lmz-var-name"><?php echo esc_html(wp_strip_all_tags($v['name'])); ?></span></td>
					<td><?php echo esc_html($pm($v['price'])); ?></td>
					<td><?php echo esc_html(null === $v['stock'] ? '-' : Lemomiz_FD_Jalali::to_persian_digits($v['stock'])); ?></td>
					<td class="lmz-cost-line"><?php echo $cost_cell($pid, $vid, $vc, $vc > 0 && !isset($costs[$vid])); ?></td>
					<td><?php echo $vc > 0 ? esc_html($pm($profit)) : '<span class="lmz-muted">-</span>'; ?></td>
					<td><?php echo $vc > 0 ? $pct_chip($pctf($v['price'], $vc)) : '<span class="lmz-muted">-</span>'; ?></td>
					<td></td>
				</tr>
			<?php
   endforeach; ?>
		<?php
 	else:
 		$profit = (float) $p['price'] - $cost; ?>
			<tr>
				<td class="lmz-sel-col"><input type="checkbox" class="lmz-pc-sel" value="<?php echo esc_attr(
    	$pid . ':0'
    ); ?>" aria-label="انتخاب <?php echo esc_attr(wp_strip_all_tags($p['name'])); ?>"></td>
				<td><span class="lmz-prod-cell"><?php echo $thumb; ?><span><b><?php echo esc_html($p['name']); ?></b></span></span></td>
				<td><?php echo esc_html($pm($p['price'])); ?></td>
				<td><?php echo esc_html(null === $p['stock'] ? '-' : Lemomiz_FD_Jalali::to_persian_digits($p['stock'])); ?></td>
				<td class="lmz-cost-line"><?php echo $cost_cell($pid, 0, $cost, false); ?></td>
				<td><?php echo $cost > 0 ? esc_html($pm($profit)) : '<span class="lmz-muted">-</span>'; ?></td>
				<td><?php echo $cost > 0 ? $pct_chip($pctf($p['price'], $cost)) : '<span class="lmz-muted">-</span>'; ?></td>
				<td class="lmz-actions"><?php echo $links; ?></td>
			</tr>
		<?php
 	endif;
 	?>
	<?php
 endforeach; ?>
	</tbody>
</table>
</div>
</div>

<div class="lmz-pview lmz-prod-grid" data-pview="cards" hidden>
	<?php foreach ($data['items'] as $p):

 	$pid = (int) $p['product_id'];
 	$is_var = 'variable' === $p['type'] && !empty($p['variations']);
 	$lines = $is_var ? $p['variations'] : [['id' => 0, 'name' => '', 'price' => $p['price'], 'stock' => $p['stock']]];
 	$prices = array_map(function ($v) {
 		return (float) $v['price'];
 	}, $lines);
 	$stock = null;
 	$pcts = [];
 	$csts = [];
 	foreach ($lines as $v) {
 		if (null !== $v['stock']) {
 			$stock = (int) $stock + (int) $v['stock'];
 		}
 		$vc = (int) $v['id'] ? $var_cost((int) $v['id'], $pid) : $unit_cost($pid);
 		if ($vc > 0) {
 			$csts[] = $vc;
 			$pcts[] = $pctf($v['price'], $vc);
 		}
 	}
 	$st_cls = null === $stock ? 'is-idle' : ($stock <= 0 ? 'is-bad' : ($stock <= 5 ? 'is-warn' : 'is-good'));
 	$st_lbl =
 		null === $stock
 			? 'بدون انبارداری'
 			: ($stock <= 0
 				? 'ناموجود'
 				: Lemomiz_FD_Jalali::to_persian_digits($stock) . ' عدد موجود');
 	$fa = ['Lemomiz_FD_Jalali', 'to_persian_digits'];
 	$img = !empty($p['image_md']) ? $p['image_md'] : $p['image'];
 	?>
		<article class="lmz-pcard">
			<div class="lmz-pcard-media">
				<?php if ($img): ?><img src="<?php echo esc_url(
	$img
); ?>" alt="" loading="lazy"><?php else: ?><span class="lmz-pcard-noimg"><?php echo Lemomiz_FD_UI::icon(
	'package',
	34
); ?></span><?php endif; ?>
				<span class="lmz-tag <?php echo esc_attr($st_cls); ?> lmz-pcard-stock"><?php echo esc_html($st_lbl); ?></span>
				<label class="lmz-pcard-check" title="انتخاب برای ثبت گروهی یا کاتالوگ"><input type="checkbox" class="lmz-pc-card-sel" value="<?php echo esc_attr(
    	$pid
    ); ?>" aria-label="انتخاب <?php echo esc_attr(wp_strip_all_tags($p['name'])); ?>"></label>
			</div>
			<div class="lmz-pcard-body">
				<h4 class="lmz-pcard-title" title="<?php echo esc_attr(wp_strip_all_tags($p['name'])); ?>"><?php echo esc_html(
	$p['name']
); ?></h4>
				<div class="lmz-pcard-price"><b><?php echo esc_html(
    	min($prices) === max($prices) ? $pm(min($prices)) : $pm(min($prices)) . ' – ' . $pm(max($prices))
    ); ?></b><small><?php echo esc_html(Lemomiz_FD_Settings::get('currency_label', 'تومان')); ?></small></div>
				<dl class="lmz-pcard-stats">
					<div><dt>هزینه تولید</dt><dd><?php echo $csts
     	? esc_html(
     		Lemomiz_FD_UI::millions_label(min($csts)) === Lemomiz_FD_UI::millions_label(max($csts))
     			? $pm(min($csts))
     			: $pm(min($csts)) . ' – ' . $pm(max($csts))
     	)
     	: '<span class="lmz-muted">ثبت نشده</span>'; ?></dd></div>
					<div><dt>حاشیه سود</dt><dd><?php echo $pcts
     	? $pct_chip(array_sum($pcts) / count($pcts))
     	: '<span class="lmz-muted">-</span>'; ?></dd></div>
				</dl>
				<?php if ($is_var): ?>
					<details class="lmz-pcard-vars">
						<summary><?php echo esc_html(call_user_func($fa, count($lines))); ?> تنوع</summary>
						<ul>
							<?php foreach ($lines as $v):

       	$vid = (int) $v['id'];
       	$vc = $var_cost($vid, $pid);
       	?>
								<li>
									<span class="lmz-pcard-vname"><?php echo esc_html(wp_strip_all_tags($v['name'])); ?></span>
									<span><?php echo esc_html($pm($v['price'])); ?></span>
									<span class="lmz-muted"><?php echo esc_html(null === $v['stock'] ? '-' : call_user_func($fa, $v['stock'])); ?></span>
									<button type="button" class="lmz-icon-btn lmz-pcost-open" data-json="<?php echo esc_attr(
         	$eye_json($pid, $vid)
         ); ?>" aria-label="هزینه‌ی تولید این تنوع" title="هزینه‌ی تولید <?php echo $vc > 0
	? esc_attr($pm($vc))
	: ''; ?>"><?php echo Lemomiz_FD_UI::icon('edit', 13); ?></button>
								</li>
							<?php
       endforeach; ?>
						</ul>
					</details>
				<?php endif; ?>
			</div>
			<footer class="lmz-pcard-foot">
				<button type="button" class="lmz-btn lmz-btn-light lmz-btn-sm lmz-pcost-open" data-json="<?php echo esc_attr(
    	$eye_json($pid, 0)
    ); ?>"><?php echo Lemomiz_FD_UI::icon('edit', 14); ?> هزینه تولید</button>
				<span class="lmz-pcard-links">
					<a class="lmz-icon-btn" href="<?php echo esc_url(
     	$p['permalink']
     ); ?>" target="_blank" rel="noopener" title="مشاهده در سایت" aria-label="مشاهده در سایت"><?php echo Lemomiz_FD_UI::icon(
	'external',
	14
); ?></a>
					<?php if ($p['edit_link']): ?><a class="lmz-icon-btn" href="<?php echo esc_url(
	$p['edit_link']
); ?>" target="_blank" rel="noopener" title="ویرایش در ووکامرس" aria-label="ویرایش در ووکامرس"><?php echo Lemomiz_FD_UI::icon(
	'settings',
	14
); ?></a><?php endif; ?>
				</span>
			</footer>
		</article>
	<?php
 endforeach; ?>
</div>
