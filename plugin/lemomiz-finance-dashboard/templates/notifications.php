<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $rmap = Lemomiz_FD_Notifications::read_map(); $active = Lemomiz_FD_Notifications::active(); $keys = array(); foreach ( $active as $a ) { $keys[ $a['key'] ] = true; } $resolved = array(); foreach ( Lemomiz_FD_Notifications::log() as $k => $e ) { if ( ! isset( $keys[ $k ] ) && ! empty( $e['resolved'] ) ) { $resolved[] = $e; } } usort( $resolved, function ( $a, $b ) { return strcmp( (string) $b['resolved'], (string) $a['resolved'] ); } ); $unread = array(); $read = array(); foreach ( $active as $a ) { if ( isset( $rmap[ $a['key'] ] ) ) { $read[] = $a; } else { $unread[] = $a; } } $fa = array( 'Lemomiz_FD_Jalali', 'to_persian_digits' ); ?>

<div class="lmz-notif-page">
	<div class="lmz-section-bar">
		<h3 class="lmz-section-title">اعلانات</h3>
		<div class="lmz-bar-actions">
			<div class="lmz-seg-tabs" role="tablist" aria-label="فیلتر اعلانات">
				<button type="button" role="tab" class="lmz-seg-tab is-active" data-nf="all" aria-selected="true">همه <span><?php echo esc_html( call_user_func( $fa, count( $active ) + count( $resolved ) ) ); ?></span></button>
				<button type="button" role="tab" class="lmz-seg-tab" data-nf="unread" aria-selected="false">خوانده‌نشده <span class="lmz-notif-count-plain"><?php echo esc_html( call_user_func( $fa, count( $unread ) ) ); ?></span></button>
				<button type="button" role="tab" class="lmz-seg-tab" data-nf="read" aria-selected="false">خوانده‌شده</button>
				<button type="button" role="tab" class="lmz-seg-tab" data-nf="resolved" aria-selected="false">رفع‌شده</button>
			</div>
			<button type="button" class="lmz-btn lmz-btn-light lmz-notif-all" <?php echo $unread ? '' : 'hidden'; ?>><?php echo Lemomiz_FD_UI::icon( 'check-all' ); ?> همه خوانده شد</button>
		</div>
	</div>

	<div class="lmz-panel lmz-notif-panel">
		<?php if ( empty( $active ) && empty( $resolved ) ) : ?>
			<div class="lmz-empty"><?php echo Lemomiz_FD_UI::icon( 'check-circle', 30 ); ?><p>هیچ اعلانی وجود ندارد. همه‌چیز مرتب است.</p></div>
		<?php else : ?>
			<?php foreach ( array_merge( $unread, $read ) as $n ) : include LEMOMIZ_FD_DIR . 'templates/partials/notif-item.php'; endforeach; ?>
			<?php if ( $resolved ) : ?>
				<h4 class="lmz-notif-sep" data-nf-sep>رفع‌شده‌ها</h4>
				<?php foreach ( array_slice( $resolved, 0, 60 ) as $n ) : include LEMOMIZ_FD_DIR . 'templates/partials/notif-item.php'; endforeach; ?>
			<?php endif; ?>
			<p class="lmz-muted lmz-nf-empty" hidden>اعلانی در این دسته نیست.</p>
		<?php endif; ?>
	</div>
</div>
<!--lmz-shared:foot-->
<p class="lmz-note">اعلان‌ها خودکار از داده‌ها ساخته می‌شوند: قسط‌های پرداخت‌نشده‌ی این ماه یا گذشته، هزینه‌های «در انتظار»ی که تاریخشان گذشته، اقساط دریافت‌نشده‌ی درگاه‌ها و سفارش‌های بدون مدل درگاه. وقتی مشکل حل شود (مثلاً قسط پرداخت شود)، اعلان به «رفع‌شده‌ها» می‌رود. علامت «خوانده شد» فقط برای حساب کاربری شما ذخیره می‌شود.</p>
<!--/lmz-shared-->
