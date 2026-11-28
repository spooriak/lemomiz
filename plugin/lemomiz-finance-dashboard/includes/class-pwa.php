<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Pwa {
	const SLUG = 'lemomiz-app';
	const MAX_FAILS = 5;
	const LOCK_TIME = 15 * MINUTE_IN_SECONDS;
	public static function init() {
		add_action('init', [__CLASS__, 'serve'], 1);
		foreach (['wp_ajax_', 'wp_ajax_nopriv_'] as $p) {
			add_action($p . 'lemomiz_app_login', [__CLASS__, 'ajax_login']);
			add_action($p . 'lemomiz_app_session', [__CLASS__, 'ajax_session']);
		}
		add_action('admin_head', [__CLASS__, 'framed_flag'], 1);
	}
	public static function app_url() {
		return home_url('/' . self::SLUG . '/');
	}
	private static function dist($file = '') {
		return LEMOMIZ_FD_DIR . 'app-dist/' . $file;
	}
	public static function serve() {
		$path = (string) wp_parse_url(
			isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '',
			PHP_URL_PATH
		);
		$base = (string) wp_parse_url(self::app_url(), PHP_URL_PATH);
		if (0 !== strpos($path, rtrim($base, '/'))) {
			return;
		}
		$rest = substr($path, strlen($base));
		if (false === $rest || '' === $rest || 'index.html' === $rest) {
			self::send_index();
		} elseif ('manifest.webmanifest' === $rest) {
			self::send_manifest();
		} elseif ('sw.js' === $rest) {
			self::send_file('sw.js', 'application/javascript; charset=utf-8', false);
		} elseif (rtrim($path, '/') === rtrim($base, '/')) {
			wp_safe_redirect(self::app_url(), 301);
			exit();
		}
	}
	private static function security_headers() {
		header('X-Content-Type-Options: nosniff');
		header('Referrer-Policy: same-origin');
		header(
			"Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; frame-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'"
		);
	}
	private static function send_file($file, $type, $cache) {
		$f = self::dist($file);
		if (!is_readable($f)) {
			status_header(404);
			exit();
		}
		status_header(200);
		header('Content-Type: ' . $type);
		header('Cache-Control: ' . ($cache ? 'public, max-age=86400' : 'no-cache'));
		self::security_headers();
		readfile($f);
		exit();
	}
	private static function send_index() {
		$f = self::dist('index.html');
		if (!is_readable($f)) {
			status_header(404);
			exit();
		}
		$assets = LEMOMIZ_FD_URL . 'app-dist/';
		$config = [
			'ajax' => admin_url('admin-ajax.php'),
			'panel' => admin_url('admin.php?page=' . LEMOMIZ_FD_SLUG),
			'app' => self::app_url(),
			'fonts' => LEMOMIZ_FD_URL . 'assets/fonts/',
			'version' => LEMOMIZ_FD_VERSION
		];
		$html = (string) file_get_contents($f);
		$html = str_replace(
			['"./assets/', '"./icons/'],
			['"' . esc_url($assets) . 'assets/', '"' . esc_url($assets) . 'icons/'],
			$html
		);
		$html = str_replace('<html ', '<html data-config="' . esc_attr(wp_json_encode($config)) . '" ', $html);
		$html = str_replace(
			'</head>',
			'<style>@font-face{font-family:LmzVazir;font-weight:400;src:url(' .
				esc_url($config['fonts']) .
				'Vazirmatn-Regular.woff2) format("woff2")}@font-face{font-family:LmzVazir;font-weight:700;src:url(' .
				esc_url($config['fonts']) .
				'Vazirmatn-Bold.woff2) format("woff2")}@font-face{font-family:LmzVazir;font-weight:800;src:url(' .
				esc_url($config['fonts']) .
				'Vazirmatn-ExtraBold.woff2) format("woff2")}</style></head>',
			$html
		);
		nocache_headers();
		status_header(200);
		header('Content-Type: text/html; charset=utf-8');
		self::security_headers();
		echo $html;
		exit();
	}
	private static function send_manifest() {
		$icons = LEMOMIZ_FD_URL . 'app-dist/icons/';
		$m = [
			'id' => self::app_url(),
			'name' => 'مالی لمومیز',
			'short_name' => 'لمومیز',
			'description' => 'پنل مالی لمومیز',
			'lang' => 'fa',
			'dir' => 'rtl',
			'start_url' => self::app_url(),
			'scope' => self::app_url(),
			'display' => 'standalone',
			'orientation' => 'any',
			'background_color' => '#f4f5fb',
			'theme_color' => '#ffc832',
			'icons' => [
				['src' => $icons . 'icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
				['src' => $icons . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
				[
					'src' => $icons . 'maskable-512.png',
					'sizes' => '512x512',
					'type' => 'image/png',
					'purpose' => 'maskable'
				]
			]
		];
		status_header(200);
		header('Content-Type: application/manifest+json; charset=utf-8');
		header('Cache-Control: no-cache');
		echo wp_json_encode($m, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit();
	}
	private static function fail_key() {
		$ip = isset($_SERVER['REMOTE_ADDR']) ? (string) wp_unslash($_SERVER['REMOTE_ADDR']) : '';
		return 'lemomiz_fd_app_fail_' . md5($ip);
	}
	private static function session_data() {
		$u = wp_get_current_user();
		return [
			'logged_in' => $u->exists(),
			'allowed' => $u->exists() && Lemomiz_FD_Security::can(),
			'name' => $u->exists() ? $u->display_name : '',
			'logout' => $u->exists() ? wp_logout_url(self::app_url()) : ''
		];
	}
	public static function ajax_session() {
		nocache_headers();
		wp_send_json_success(self::session_data());
	}
	public static function ajax_login() {
		nocache_headers();
		$host = Lemomiz_FD_License::site_host();
		if (
			!is_ssl() &&
			!in_array($host, ['localhost', '127.0.0.1'], true) &&
			!preg_match('/\.(test|local)$/', $host)
		) {
			wp_send_json_error(['message' => 'ورود فقط با اتصال امن (https) ممکن است.'], 403);
		}
		$key = self::fail_key();
		$fails = (int) get_transient($key);
		if ($fails >= self::MAX_FAILS) {
			wp_send_json_error(['message' => 'تلاش ناموفق زیاد بود. ۱۵ دقیقه‌ی دیگر دوباره امتحان کنید.'], 429);
		}
		$login = isset($_POST['log']) ? sanitize_user(wp_unslash($_POST['log'])) : '';
		$pass = isset($_POST['pwd']) ? (string) wp_unslash($_POST['pwd']) : '';
		if ('' === $login || '' === $pass) {
			wp_send_json_error(['message' => 'نام کاربری و رمز عبور را وارد کنید.'], 400);
		}
		$user = wp_signon(['user_login' => $login, 'user_password' => $pass, 'remember' => true], is_ssl());
		if (is_wp_error($user)) {
			set_transient($key, $fails + 1, self::LOCK_TIME);
			wp_send_json_error(['message' => 'نام کاربری یا رمز عبور درست نیست.'], 401);
		}
		wp_set_current_user($user->ID);
		if (!Lemomiz_FD_Security::can()) {
			wp_logout();
			set_transient($key, $fails + 1, self::LOCK_TIME);
			wp_send_json_error(['message' => 'این حساب به پنل مالی دسترسی ندارد.'], 403);
		}
		delete_transient($key);
		wp_send_json_success(self::session_data());
	}
	public static function framed_flag() {
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (!$screen || false === strpos((string) $screen->id, LEMOMIZ_FD_SLUG)) {
			return;
		}
		echo "<script>try{if(window.top!==window.self&&window.top.location.pathname.indexOf('/" .
			esc_js(self::SLUG) .
			"/')!==-1){document.documentElement.classList.add('lmz-framed');}}catch(e){}</script>\n";
	}
}
