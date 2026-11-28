<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_License {
	const OPTION = 'lemomiz_fd_license';
	const ENFORCE = false;
	const PUBLIC_KEY = 'mEBi48rg3NVjyB5RMKFlKUxROMK3SgfiSzZFsF5rg4o=';
	private static $state = null;
	private static function b64url_decode($s) {
		$s = strtr((string) $s, '-_', '+/');
		$p = strlen($s) % 4;
		if ($p) {
			$s .= str_repeat('=', 4 - $p);
		}
		return base64_decode($s, true);
	}
	public static function site_host() {
		$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
		return 0 === strpos($host, 'www.') ? substr($host, 4) : $host;
	}
	private static function is_dev_host($host) {
		return in_array($host, ['localhost', '127.0.0.1', '::1'], true) ||
			(bool) preg_match('/\.(test|local|localhost)$/', $host);
	}
	public static function check($key) {
		$out = ['valid' => false, 'reason' => 'missing', 'payload' => []];
		$key = trim((string) $key);
		if ('' === $key) {
			return $out;
		}
		$parts = explode('.', $key);
		if (2 !== count($parts)) {
			$out['reason'] = 'format';
			return $out;
		}
		$json = self::b64url_decode($parts[0]);
		$sig = self::b64url_decode($parts[1]);
		$pub = base64_decode(self::PUBLIC_KEY, true);
		if (
			false === $json ||
			false === $sig ||
			64 !== strlen($sig) ||
			!function_exists('sodium_crypto_sign_verify_detached')
		) {
			$out['reason'] = 'format';
			return $out;
		}
		try {
			$ok = sodium_crypto_sign_verify_detached($sig, $parts[0], $pub);
		} catch (Exception $e) {
			$ok = false;
		}
		if (!$ok) {
			$out['reason'] = 'signature';
			return $out;
		}
		$p = json_decode($json, true);
		if (!is_array($p) || empty($p['d'])) {
			$out['reason'] = 'format';
			return $out;
		}
		$out['payload'] = $p;
		$host = self::site_host();
		$dom = strtolower((string) $p['d']);
		if ($host !== $dom && substr($host, -strlen('.' . $dom)) !== '.' . $dom) {
			$out['reason'] = 'domain';
			return $out;
		}
		if (!empty($p['e']) && gmdate('Y-m-d') > (string) $p['e']) {
			$out['reason'] = 'expired';
			return $out;
		}
		$out['valid'] = true;
		$out['reason'] = '';
		return $out;
	}
	public static function state() {
		if (null === self::$state) {
			self::$state = self::is_dev_host(self::site_host())
				? ['valid' => true, 'reason' => 'dev', 'payload' => []]
				: self::check(get_option(self::OPTION, ''));
		}
		return self::$state;
	}
	public static function enforced() {
		return (bool) apply_filters('lemomiz_fd_license_enforced', self::ENFORCE);
	}
	public static function is_valid() {
		return !self::enforced() || (bool) self::state()['valid'];
	}
	public static function activate($key) {
		$res = self::check($key);
		if ($res['valid']) {
			update_option(self::OPTION, trim((string) $key), false);
			self::$state = $res;
		}
		return $res;
	}
	public static function reason_text($reason) {
		$map = [
			'missing' => 'کلید لایسنس وارد نشده است.',
			'format' => 'کلید لایسنس معتبر نیست.',
			'signature' => 'کلید لایسنس معتبر نیست.',
			'domain' => 'این کلید برای دامنه‌ی دیگری صادر شده است.',
			'expired' => 'اعتبار این کلید تمام شده است.'
		];
		return $map[$reason] ?? '';
	}
	public static function render_screen() {
		$st = self::state();
		$adm = current_user_can('manage_options');
		?>
		<div class="lmz-app lmz-license-wrap" dir="rtl">
			<div class="lmz-license-card">
				<span class="lmz-license-ico" aria-hidden="true"><?php echo Lemomiz_FD_UI::icon('key', 26); ?></span>
				<h1>فعال‌سازی پنل مالی</h1>
				<p>برای استفاده از افزونه، کلید لایسنسی را که برای دامنه‌ی <b dir="ltr"><?php echo esc_html(
    	self::site_host()
    ); ?></b> صادر شده وارد کنید. داده‌های شما دست نخورده باقی می‌ماند.</p>
				<?php if ('missing' !== $st['reason'] && '' !== self::reason_text($st['reason'])): ?>
					<p class="lmz-license-err"><?php echo esc_html(self::reason_text($st['reason'])); ?></p>
				<?php endif; ?>
				<?php if ($adm): ?>
					<form class="lmz-ajax-form lmz-form" data-route="license_save">
						<div class="lmz-field lmz-field-wide"><label for="lmz-license-key">کلید لایسنس</label><textarea class="lmz-textarea lmz-ltr" id="lmz-license-key" name="license_key" rows="4" dir="ltr" required></textarea></div>
						<div class="lmz-form-actions"><button type="submit" class="lmz-btn"><?php echo Lemomiz_FD_UI::icon(
      	'check'
      ); ?> فعال‌سازی</button></div>
					</form>
				<?php else: ?>
					<p class="lmz-muted">فعال‌سازی فقط با حساب مدیر کل سایت انجام می‌شود.</p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
