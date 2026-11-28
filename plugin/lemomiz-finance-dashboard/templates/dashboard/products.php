<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $pp = $d['products']; $fa = array( 'Lemomiz_FD_Jalali', 'to_persian_digits' ); $tabs = array( 'top' => 'پرفروش‌ترین', 'profit' => 'سودآورترین', 'low' => 'کم‌فروش‌ترین' ); ?>
<section class="lmz-dcard lmz-dash-products" aria-labelledby="lmz-pp-t" data-ptabs>
	<header class="lmz-dcard-head">
		<h3 id="lmz-pp-t">عملکرد محصولات</h3>
		<div class="lmz-range" role="tablist" aria-label="نوع فهرست">
			<?php $first = true; foreach ( $tabs as $tk => $tl ) : ?>
				<button type="button" role="tab" class="lmz-range-btn <?php echo $first ? 'is-active' : ''; ?>" data-ptab="<?php echo esc_attr( $tk ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>"><?php echo esc_html( $tl ); ?></button>
			<?php $first = false; endforeach; ?>
		</div>
	</header>
	<?php $first = true; foreach ( $tabs as $tk => $tl ) : ?>
		<div class="lmz-ptab-pane" data-ptab-pane="<?php echo esc_attr( $tk ); ?>" <?php echo $first ? '' : 'hidden'; ?>>
			<?php if ( empty( $pp[ $tk ] ) ) : ?>
				<p class="lmz-empty-line"><?php echo 'profit' === $tk ? 'برای دیدن سود، هزینه‌ی تولید محصولات را در بخش محصولات ثبت کنید.' : 'در این ماه فروشی ثبت نشده است.'; ?></p>
			<?php else : ?>
				<div class="lmz-table-scroll">
				<table class="lmz-ptable">
					<thead><tr><th>محصول</th><th>تعداد</th><th>فروش</th><th>سود</th><th>حاشیه</th></tr></thead>
					<tbody>
					<?php foreach ( $pp[ $tk ] as $i => $p ) : ?>
						<tr>
							<td><span class="lmz-rank"><?php echo esc_html( call_user_func( $fa, $i + 1 ) ); ?></span><?php echo esc_html( $p['name'] ); ?></td>
							<td><?php echo esc_html( call_user_func( $fa, $p['qty'] ) ); ?></td>
							<td><?php echo esc_html( Lemomiz_FD_UI::millions_label( $p['rev'] ) ); ?></td>
							<td class="<?php echo null !== $p['profit'] && $p['profit'] < 0 ? 'lmz-neg' : ''; ?>"><?php echo null === $p['profit'] ? '-' : esc_html( Lemomiz_FD_UI::millions_label( $p['profit'] ) ); ?></td>
							<td><?php if ( null === $p['margin'] ) : ?>-<?php else : ?><span class="lmz-mbar"><i style="width:<?php echo esc_attr( max( 0, min( 100, round( $p['margin'] ) ) ) ); ?>%"></i></span> <?php echo esc_html( call_user_func( $fa, round( $p['margin'] ) ) . '٪' ); ?><?php endif; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			<?php endif; ?>
		</div>
	<?php $first = false; endforeach; ?>
</section>
