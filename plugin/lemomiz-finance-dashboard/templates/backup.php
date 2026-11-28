<?php
 if ( ! defined( 'ABSPATH' ) ) { exit; } $flag = isset( $_GET['lmz_flag'] ) ? sanitize_key( wp_unslash( $_GET['lmz_flag'] ) ) : ''; $csv_types = array( 'expenses' => 'هزینه‌ها', 'loans_full' => 'وام‌ها و اقساط', 'personnel' => 'پرسنل و پرداخت حقوق', 'products' => 'محصولات', 'customers' => 'مشتریان', 'sales' => 'فروش (سال جاری)', 'monthly_report' => 'گزارش ماهانه (سال جاری)', ); ?>

<?php if ( 'import_ok' === $flag ) : ?>
	<div class="lmz-alert lmz-alert-info" style="margin:0 0 16px;">بازیابی با موفقیت انجام شد. داده‌های دستی افزونه اضافه شدند (ووکامرس دست‌نخورده ماند).</div>
<?php elseif ( 'import_error' === $flag ) : ?>
	<div class="lmz-alert lmz-alert-danger" style="margin:0 0 16px;">فایل بکاپ نامعتبر بود یا قابل خواندن نبود. فقط فایل JSON خروجی همین افزونه پذیرفته می‌شود.</div>
<?php endif; ?>

<div class="lmz-alert lmz-alert-warn" style="margin:0 0 16px;">
	هشدار: پیش از بازیابی، از داده‌های فعلی خود نسخه‌ی پشتیبان بگیرید. بازیابی، رکوردهای موجود در فایل را به‌عنوان رکورد جدید اضافه می‌کند و ممکن است داده‌های فعلی افزونه را تغییر دهد. فقط داده‌های اختصاصی افزونه بازیابی می‌شوند؛ محصولات و سفارش‌های ووکامرس هرگز تغییر نمی‌کنند.
</div>

<div class="lmz-note">
	خروجی JSON یک بکاپ کامل از همه‌ی داده‌های دستی افزونه است و برای بازیابی استفاده می‌شود.
	خروجی CSV برای باز کردن در اکسل مناسب است. هیچ خروجی‌ای شامل داده‌ی ووکامرس نیست و بازیابی هرگز سفارش‌ها یا محصولات را تغییر نمی‌دهد.
</div>

<div class="lmz-grid-2">
	<div class="lmz-panel">
		<h3>خروجی CSV <?php echo Lemomiz_FD_UI::info( 'برای هر جدول یک فایل CSV با کدگذاری UTF-8 دانلود می‌شود.' ); ?></h3>
		<div style="display:flex;flex-wrap:wrap;gap:8px;">
			<?php foreach ( $csv_types as $type => $label ) : ?>
				<a class="lmz-btn lmz-btn-light lmz-btn-sm" href="<?php echo esc_url( Lemomiz_FD_Export::url( 'lemomiz_export_csv', array( 'type' => $type ) ) ); ?>">
					<?php echo Lemomiz_FD_UI::icon( 'download', 14 ); ?> <?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="lmz-panel">
		<h3>بکاپ کامل (JSON) <?php echo Lemomiz_FD_UI::info( 'شامل همه‌ی جدول‌های دستی افزونه. این فایل را برای بازیابی نگه دارید.' ); ?></h3>
		<a class="lmz-btn" href="<?php echo esc_url( Lemomiz_FD_Export::url( 'lemomiz_export_json' ) ); ?>"><?php echo Lemomiz_FD_UI::icon( 'download', 15 ); ?> دانلود بکاپ JSON</a>
	</div>
</div>

<div class="lmz-panel">
	<h3>بازیابی از فایل JSON <?php echo Lemomiz_FD_UI::info( 'فایل بکاپ JSON این افزونه را انتخاب کنید. رکوردها به‌صورت رکورد جدید اضافه می‌شوند (جایگزینی کامل انجام نمی‌شود).' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="lmz-form">
		<input type="hidden" name="action" value="lemomiz_import_json">
		<?php wp_nonce_field( Lemomiz_FD_Security::NONCE_ACTION ); ?>
		<div class="lmz-field">
			<label>فایل بکاپ (JSON)</label>
			<input class="lmz-input" type="file" name="backup_file" accept="application/json,.json" required>
		</div>
		<div class="lmz-form-actions">
			<button type="submit" class="lmz-btn lmz-btn-good">بازیابی داده‌ها</button>
		</div>
	</form>
</div>
