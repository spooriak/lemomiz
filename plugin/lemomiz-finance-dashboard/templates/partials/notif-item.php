<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $n_read = isset( $rmap[ $n['key'] ] ); $n_resolved = ! empty( $n['resolved'] ); $n_level = in_array( $n['level'] ?? '', array( 'danger', 'warn', 'info' ), true ) ? $n['level'] : 'info'; ?>
<div class="lmz-notif lmz-notif-<?php echo esc_attr( $n_level ); ?> <?php echo $n_read ? 'is-read' : 'is-unread'; ?> <?php echo $n_resolved ? 'is-resolved' : ''; ?>" data-key="<?php echo esc_attr( $n['key'] ); ?>">
	<span class="lmz-notif-ico" aria-hidden="true"><?php echo Lemomiz_FD_UI::icon( $n['icon'] ?? 'bell', 16 ); ?></span>
	<div class="lmz-notif-body">
		<div class="lmz-notif-title">
			<?php if ( ! $n_read && ! $n_resolved ) : ?><span class="lmz-unread-dot" title="خوانده‌نشده"></span><span class="screen-reader-text">خوانده‌نشده: </span><?php endif; ?>
			<b><?php echo esc_html( $n['title'] ); ?></b>
			<?php if ( $n_resolved ) : ?><span class="lmz-chip lmz-chip-good">رفع شد</span><?php endif; ?>
		</div>
		<p class="lmz-notif-desc"><?php echo esc_html( $n['desc'] ); ?></p>
		<?php if ( ! empty( $n['link'] ) && ! $n_resolved ) : ?>
			<a class="lmz-notif-link" href="<?php echo esc_url( $n['link'] ); ?>" data-notif-go="<?php echo esc_attr( $n['key'] ); ?>"><?php echo esc_html( $n['link_label'] ?? 'مشاهده' ); ?> <?php echo Lemomiz_FD_UI::icon( 'arrow-left', 13 ); ?></a>
		<?php endif; ?>
	</div>
	<?php if ( ! $n_resolved ) : ?>
		<button type="button" class="lmz-notif-check" data-notif-read="<?php echo esc_attr( $n['key'] ); ?>" aria-pressed="<?php echo $n_read ? 'true' : 'false'; ?>" title="<?php echo $n_read ? 'برگرداندن به خوانده‌نشده' : 'علامت‌گذاری به‌عنوان خوانده‌شده'; ?>" aria-label="<?php echo $n_read ? 'برگرداندن به خوانده‌نشده' : 'خوانده شد'; ?>"><?php echo Lemomiz_FD_UI::icon( 'check', 15 ); ?></button>
	<?php endif; ?>
</div>
