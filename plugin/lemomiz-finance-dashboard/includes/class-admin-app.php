<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Admin_App {
	private $hook_suffix = '';
	public static function menu() {
		$menu = [
			'dashboard' => [
				'داشبورد',
				'home',
				'children' => [['داشبورد', 'dashboard', []], ['اعلانات', 'notifications', []]]
			],
			'products' => ['محصولات', 'package'],
			'sales' => [
				'سفارشات و مشتریان',
				'bag',
				'children' => [['سفارشات', 'sales', []], ['مشتریان', 'customers', []]]
			],
			'expenses' => ['پرداخت‌ها و هزینه‌ها', 'wallet'],
			'loans' => ['تعهدات و اقساط', 'calendar'],
			'finspace' => ['اعضا و حساب‌ها', 'users'],
			'gateways' => ['تسویه درگاه‌ها', 'bank'],
			'report' => [
				'گزارش‌ها',
				'chart',
				'children' => [
					['گزارش ماهانه', 'report', ['mode' => 'monthly']],
					['گزارش سالانه', 'report', ['mode' => 'annual']]
				]
			],
			'settings' => [
				'تنظیمات',
				'settings',
				'children' => [
					['عمومی', 'settings', ['tab' => 'general']],
					['دسته‌ها و نقش‌ها', 'settings', ['tab' => 'categories']],
					['ذخایر ماهانه', 'settings', ['tab' => 'reserves']],
					['برچسب پستی', 'settings', ['tab' => 'label']],
					['درگاه‌ها و شرایط تسویه', 'settings', ['tab' => 'gateways']]
				]
			],
			'backup' => ['پشتیبان‌گیری و خروجی', 'download']
		];
		if (function_exists('current_user_can') && current_user_can('manage_options')) {
			$menu['settings']['children'][] = ['اتصال به افزونه سبد', 'settings', ['tab' => 'api']];
		}
		return $menu;
	}
	public function init() {
		add_action('admin_menu', [$this, 'register_menu']);
		add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
	}
	public function register_menu() {
		$cap = Lemomiz_FD_Security::capability();
		$this->hook_suffix = add_menu_page(
			'مالی لمومیز',
			'مالی لمومیز',
			$cap,
			LEMOMIZ_FD_SLUG,
			[$this, 'render_app'],
			'dashicons-chart-area',
			56
		);
	}
	public function enqueue_assets($hook) {
		if ($hook !== $this->hook_suffix) {
			return;
		}
		wp_enqueue_style('lemomiz-fd-app', LEMOMIZ_FD_URL . 'assets/css/admin-app.css', [], LEMOMIZ_FD_VERSION);
		wp_enqueue_script('lemomiz-fd-app', LEMOMIZ_FD_URL . 'assets/js/admin-app.js', [], LEMOMIZ_FD_VERSION, true);
		$cur_view = isset($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : 'dashboard';
		if ('settings' === $cur_view) {
			wp_enqueue_media();
		}
		if (in_array($cur_view, ['report', 'expenses', 'dashboard', 'gateways', 'finspace'], true)) {
			wp_enqueue_script(
				'lemomiz-fd-chartjs',
				LEMOMIZ_FD_URL . 'assets/vendor/chart.umd.min.js',
				[],
				'4.4.1',
				true
			);
		}
		if (in_array($cur_view, ['sales', 'products'], true)) {
			wp_enqueue_script('lemomiz-fd-jspdf', LEMOMIZ_FD_URL . 'assets/vendor/jspdf.umd.min.js', [], '2.5.1', true);
		}
		$logo_id = (int) Lemomiz_FD_Settings::get('logo_id', 0);
		$sender = [
			'name' => (string) Lemomiz_FD_Settings::get('sender_name', ''),
			'address' => (string) Lemomiz_FD_Settings::get('sender_address', ''),
			'phone' => (string) Lemomiz_FD_Settings::get('sender_phone', ''),
			'sapost' => (string) Lemomiz_FD_Settings::get('sender_sapost', ''),
			'nid' => (string) Lemomiz_FD_Settings::get('sender_national_id', ''),
			'messenger' => (string) Lemomiz_FD_Settings::get('sender_messenger', '')
		];
		[$cjy, $cjm] = Lemomiz_FD_Jalali::current_shamsi();
		wp_localize_script('lemomiz-fd-app', 'LemomizFD', [
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce' => Lemomiz_FD_Security::nonce(),
			'action' => 'lemomiz_finance',
			'slug' => LEMOMIZ_FD_SLUG,
			'adminUrl' => admin_url(),
			'jy' => (int) $cjy,
			'jm' => (int) $cjm,
			'months' => array_values(Lemomiz_FD_Jalali::$months),
			'currency' => (string) Lemomiz_FD_Settings::get('currency_label', 'تومان'),
			'sender' => 'sales' === $cur_view ? $sender : null,
			'assetUrl' => LEMOMIZ_FD_URL . 'assets/',
			'settingsLabelUrl' => self::view_url('settings', null, null, ['tab' => 'label']),
			'logoUrl' =>
				'sales' === $cur_view && $logo_id ? (string) wp_get_attachment_image_url($logo_id, 'medium') : ''
		]);
		add_filter('admin_body_class', [$this, 'body_class']);
	}
	public function body_class($classes) {
		return $classes . ' lemomiz-fd-fullscreen ' . (self::in_app() ? ' lemomiz-fd-in-app ' : '');
	}
	public static function in_app() {
		$ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) wp_unslash($_SERVER['HTTP_USER_AGENT']) : '';
		return false !== strpos($ua, 'LemomizApp/');
	}
	public function render_app() {
		Lemomiz_FD_Security::require_capability();
		if (!Lemomiz_FD_License::is_valid()) {
			Lemomiz_FD_License::render_screen();
			return;
		}
		$view = isset($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : 'dashboard';
		if ('personnel' === $view) {
			$view = 'finspace';
		}
		if ('gwmodels' === $view) {
			$view = 'settings';
			$_GET['tab'] = 'gateways';
			$_GET['view'] = 'settings';
		}
		$menu = self::menu();
		if (!self::view_exists($view)) {
			$view = 'dashboard';
		}
		[$cur_jy, $cur_jm] = Lemomiz_FD_Jalali::current_shamsi();
		$jy = isset($_GET['jy']) ? Lemomiz_FD_Security::int($_GET['jy']) : $cur_jy;
		$jm = isset($_GET['jm']) ? Lemomiz_FD_Security::int($_GET['jm']) : $cur_jm;
		if ($jm < 1 || $jm > 12) {
			$jm = $cur_jm;
		}
		if ($jy < 1300 || $jy > 1500) {
			$jy = $cur_jy;
		}
		$refresh = false;
		if (isset($_GET['lmz_refresh']) && '1' === $_GET['lmz_refresh']) {
			if (
				isset($_GET['_wpnonce']) &&
				wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), Lemomiz_FD_Security::NONCE_ACTION)
			) {
				$refresh = true;
				Lemomiz_FD_Calculator::flush_cache($jy, $jm);
			}
		}
		$period_views = ['dashboard', 'sales', 'report', 'personnel', 'customers', 'gateways'];
		$ctx = [
			'view' => $view,
			'menu' => $menu,
			'jy' => $jy,
			'jm' => $jm,
			'refresh' => $refresh,
			'show_period' => in_array($view, $period_views, true)
		];
		include LEMOMIZ_FD_DIR . 'templates/app-shell.php';
	}
	public static function view_url($view, $jy = null, $jm = null, $extra = []) {
		$args = ['page' => LEMOMIZ_FD_SLUG, 'view' => $view];
		if ($jy) {
			$args['jy'] = (int) $jy;
		}
		if ($jm) {
			$args['jm'] = (int) $jm;
		}
		$args = array_merge($args, $extra);
		return add_query_arg($args, admin_url('admin.php'));
	}
	public static function view_exists($view) {
		foreach (self::menu() as $slug => $item) {
			if ($slug === $view) {
				return true;
			}
			foreach ((array) ($item['children'] ?? []) as $ch) {
				if ($ch[1] === $view) {
					return true;
				}
			}
		}
		return false;
	}
	public static function view_label($view) {
		foreach (self::menu() as $slug => $item) {
			foreach ((array) ($item['children'] ?? []) as $ch) {
				if ($ch[1] === $view && self::child_is_current($ch)) {
					return $ch[0];
				}
			}
			if ($slug === $view) {
				return $item[0];
			}
		}
		return '';
	}
	public static function child_is_current($ch) {
		$view = isset($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : 'dashboard';
		if ($ch[1] !== $view) {
			return false;
		}
		foreach ((array) $ch[2] as $k => $v) {
			$cur = isset($_GET[$k]) ? sanitize_key(wp_unslash($_GET[$k])) : '';
			if ('mode' === $k && '' === $cur) {
				$cur = 'monthly';
			}
			if ('tab' === $k && '' === $cur) {
				$cur = 'general';
			}
			if ((string) $v !== $cur) {
				return false;
			}
		}
		return true;
	}
	public static function render_plain($template, $ctx) {
		$view = $ctx['view'];
		$jy = (int) $ctx['jy'];
		$jm = (int) $ctx['jm'];
		$menu = $ctx['menu'];
		global $wpdb;
		ob_start();
		include $template;
		$html = (string) ob_get_clean();
		$foot = self::extract_marked($html, 'foot');
		return $html . self::footnotes_html($foot);
	}
	private static function footnotes_html($foot) {
		if ('' === trim($foot)) {
			return '';
		}
		return '<aside class="lmz-footnotes" aria-label="توضیحات این بخش"><h4>توضیحات</h4>' . $foot . '</aside>';
	}
	public static function period_form_html($view, $jy, $jm, $with_month = true) {
		return '';
	}
	public static function uses_month_tabs($view) {
		return in_array($view, ['sales', 'personnel', 'gateways', 'expenses'], true);
	}
	public static function render_month_panes($template, $ctx) {
		$view = $ctx['view'];
		$jy = (int) $ctx['jy'];
		$active = (int) $ctx['jm'];
		$render = function ($jm) use ($template, $ctx, $view, $jy) {
			global $wpdb;
			$menu = $ctx['menu'];
			ob_start();
			include $template;
			return ob_get_clean();
		};
		$top = '';
		$bottom = '';
		$popups = '';
		$foot = '';
		$actions = '';
		$panes = [];
		$order = array_merge([$active], array_diff(range(1, 12), [$active]));
		foreach ($order as $m) {
			$html = (string) $render($m);
			$f = self::extract_marked($html, 'foot');
			$t = self::extract_marked($html, 'top');
			$b = self::extract_marked($html, 'bottom');
			$ac = self::extract_marked($html, 'actions');
			$p = self::extract_popups($html);
			if ($m === $active) {
				$top = $t;
				$bottom = $b;
				$popups = $p;
				$foot = $f;
				$actions = $ac;
			} else {
				$html = preg_replace(
					'/\s(id|for|aria-labelledby|aria-controls)="([^"]+)"/',
					' $1="$2--m' . $m . '"',
					$html
				);
			}
			$panes[$m] = $html;
		}
		ksort($panes);
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		$years = [];
		for ($y = $cy + 1; $y >= $cy - 6; $y--) {
			$years[] = $y;
		}
		if (method_exists('Lemomiz_FD_Calculator', 'data_years')) {
			$years = array_unique(
				array_merge($years, array_map('intval', (array) Lemomiz_FD_Calculator::data_years()))
			);
			rsort($years);
		}
		$extra = 'report' === $view ? ['mode' => 'monthly'] : [];
		$sums = self::month_tab_sums($view, $jy);
		ob_start();
		echo $top;
		?>
		<div class="lmz-mperiod" data-mtabs-root data-mtabs-url="1">
			<div class="lmz-mperiod-bar">
				<div class="lmz-mperiod-head">
					<h3 class="lmz-section-title"><?php echo esc_html(self::month_bar_title($view, $jy)); ?></h3>
					<select class="lmz-select lmz-year-nav" aria-label="انتخاب سال">
						<?php foreach ($years as $y): ?>
							<option value="<?php echo esc_url(self::view_url($view, $y, $active, $extra)); ?>" <?php selected(
	$jy,
	$y
); ?>><?php echo esc_html('سال ' . Lemomiz_FD_Jalali::to_persian_digits($y)); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="lmz-btn lmz-btn-sm lmz-period-apply lmz-year-go"><?php echo Lemomiz_FD_UI::icon(
     	'check',
     	14
     ); ?><span>نمایش</span></button>
					<?php if ('' !== trim($actions)): ?>
						<div class="lmz-mperiod-actions"><?php echo $actions; ?></div>
					<?php endif; ?>
				</div>
				<div class="lmz-mtabs" role="tablist" aria-label="ماه‌های سال">
					<?php for ($i = 1; $i <= 12; $i++):
     	$is_cur = (int) $cy === $jy && (int) $cm === $i; ?>
						<button type="button" role="tab" id="lmz-mtab-<?php echo esc_attr($i); ?>" aria-controls="lmz-mpane-<?php echo esc_attr(
	$i
); ?>" class="lmz-mtab <?php echo $i === $active ? 'is-active' : ''; ?> <?php echo $is_cur
 	? 'is-current'
 	: ''; ?> <?php echo $jy > (int) $cy || ($jy === (int) $cy && $i > (int) $cm)
 	? 'is-future'
 	: ''; ?>" data-mtab="<?php echo esc_attr($i); ?>" aria-selected="<?php echo $i === $active
	? 'true'
	: 'false'; ?>"<?php echo isset($sums[$i]['title']) ? ' title="' . esc_attr($sums[$i]['title']) . '"' : ''; ?>>
							<span class="lmz-mtab-name"><?php echo esc_html(Lemomiz_FD_Jalali::$months[$i]); ?></span>
							<?php if ($sums): ?>
								<span class="lmz-mtab-sum"><?php echo esc_html($sums[$i]['text'] ?? '-'); ?></span>
							<?php else: ?>
								<span class="lmz-mtab-sum"><?php echo $is_cur
        	? 'ماه جاری'
        	: esc_html(Lemomiz_FD_Jalali::to_persian_digits($i)); ?></span>
							<?php endif; ?>
						</button>
					<?php
     endfor; ?>
				</div>
			</div>
			<?php foreach ($panes as $m => $html): ?>
				<div class="lmz-mtab-pane lmz-mp-pane" id="lmz-mpane-<?php echo esc_attr($m); ?>" data-mpane="<?php echo esc_attr(
	$m
); ?>" role="tabpanel" aria-labelledby="lmz-mtab-<?php echo esc_attr($m); ?>" <?php echo (int) $m === $active
	? ''
	: 'hidden'; ?>>
					<?php echo $html; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
  echo $bottom;
  echo self::footnotes_html($foot);
  echo $popups;
  return ob_get_clean();
	}
	public static function month_link_bar($view, $jy, $jm, $extra, $title, $sums = []) {
		[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
		$years = range((int) $cy + 1, (int) $cy - 6);
		$years = array_unique(array_merge($years, array_map('intval', (array) Lemomiz_FD_Calculator::data_years())));
		rsort($years);
		ob_start();
		?>
		<div class="lmz-mperiod is-links">
			<div class="lmz-mperiod-bar">
				<div class="lmz-mperiod-head">
					<h3 class="lmz-section-title"><?php echo esc_html($title); ?></h3>
					<select class="lmz-select lmz-year-nav" aria-label="انتخاب سال">
						<?php foreach ($years as $y): ?>
							<option value="<?php echo esc_url(self::view_url($view, $y, $jm, $extra)); ?>" <?php selected(
	(int) $jy,
	$y
); ?>><?php echo esc_html('سال ' . Lemomiz_FD_Jalali::to_persian_digits($y)); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="lmz-btn lmz-btn-sm lmz-period-apply lmz-year-go"><?php echo Lemomiz_FD_UI::icon(
     	'check',
     	14
     ); ?><span>نمایش</span></button>
				</div>
				<nav class="lmz-mtabs" aria-label="ماه‌های سال">
					<?php for ($i = 1; $i <= 12; $i++):

     	$is_cur = (int) $cy === (int) $jy && (int) $cm === $i;
     	$is_fut = (int) $jy > (int) $cy || ((int) $jy === (int) $cy && $i > (int) $cm);
     	?>
						<a class="lmz-mtab <?php echo $i === (int) $jm ? 'is-active' : ''; ?> <?php echo $is_cur
 	? 'is-current'
 	: ''; ?> <?php echo $is_fut ? 'is-future' : ''; ?>" href="<?php echo esc_url(
	self::view_url($view, $jy, $i, $extra)
); ?>" <?php
echo $i === (int) $jm ? 'aria-current="page"' : '';
echo isset($sums[$i]['title']) ? ' title="' . esc_attr($sums[$i]['title']) . '"' : '';
?>>
							<span class="lmz-mtab-name"><?php echo esc_html(Lemomiz_FD_Jalali::$months[$i]); ?></span>
							<span class="lmz-mtab-sum"><?php echo esc_html(
       	$sums[$i]['text'] ?? ($is_cur ? 'ماه جاری' : Lemomiz_FD_Jalali::to_persian_digits($i))
       ); ?></span>
						</a>
					<?php
     endfor; ?>
				</nav>
			</div>
		</div>
		<?php return (string) ob_get_clean();
	}
	public static function month_bar_title($view, $jy) {
		$y = Lemomiz_FD_Jalali::to_persian_digits((int) $jy);
		switch ($view) {
			case 'sales':
				return 'فروش ماهانه سال ' . $y;
			case 'expenses':
				return 'پرداخت‌ها و هزینه‌های ماهانه سال ' . $y;
			default:
				return 'ماه‌های سال ' . $y;
		}
	}
	public static function month_tab_sums($view, $jy) {
		$cur = (string) Lemomiz_FD_Settings::get('currency_label', 'تومان');
		$out = [];
		$fmt = function ($v) use ($cur) {
			return $v > 0
				? ['text' => Lemomiz_FD_UI::millions_label($v), 'title' => Lemomiz_FD_Jalali::money($v) . ' ' . $cur]
				: ['text' => '-', 'title' => 'بدون مبلغ'];
		};
		if ('sales' === $view) {
			if (!Lemomiz_FD_WooCommerce_Reader::is_active()) {
				return [];
			}
			[$cy, $cm] = Lemomiz_FD_Jalali::current_shamsi();
			for ($m = 1; $m <= 12; $m++) {
				if ((int) $jy > (int) $cy || ((int) $jy === (int) $cy && $m > (int) $cm)) {
					$out[$m] = ['text' => '-', 'title' => 'ماه آینده'];
					continue;
				}
				$s = Lemomiz_FD_WooCommerce_Reader::get_month_sales((int) $jy, $m);
				$out[$m] = $fmt((float) $s['total_revenue']);
			}
			return $out;
		}
		if ('gateways' === $view) {
			// Same figure as the "cash received this month" card: cash sales plus installments due.
			for ($m = 1; $m <= 12; $m++) {
				$c = Lemomiz_FD_Gateway::month_cash((int) $jy, $m);
				$out[$m] = $fmt((float) $c['cash_receipt']);
			}
			return $out;
		}
		if ('expenses' === $view) {
			$py = Lemomiz_FD_Calculator::payments_year((int) $jy);
			for ($m = 1; $m <= 12; $m++) {
				$out[$m] = $fmt((float) $py['m_exp'][$m] + (float) $py['m_sal'][$m] + (float) $py['m_inst_paid'][$m]);
			}
			return $out;
		}
		return [];
	}
	private static function extract_marked(&$html, $tag) {
		$out = '';
		$open = '<!--lmz-shared:' . $tag . '-->';
		$close = '<!--/lmz-shared-->';
		while (false !== ($a = strpos($html, $open))) {
			$b = strpos($html, $close, $a);
			if (false === $b) {
				break;
			}
			$out .= substr($html, $a + strlen($open), $b - $a - strlen($open));
			$html = substr($html, 0, $a) . substr($html, $b + strlen($close));
		}
		return $out;
	}
	private static function extract_popups(&$html) {
		$out = '';
		$offset = 0;
		while (preg_match('/<div class="lmz-popup"[^>]*>/', $html, $mm, PREG_OFFSET_CAPTURE, $offset)) {
			$start = $mm[0][1];
			$pos = $start + strlen($mm[0][0]);
			$depth = 1;
			while ($depth > 0 && preg_match('/<div\b|<\/div>/i', $html, $t, PREG_OFFSET_CAPTURE, $pos)) {
				$depth += '</div>' === strtolower($t[0][0]) ? -1 : 1;
				$pos = $t[0][1] + strlen($t[0][0]);
			}
			$out .= substr($html, $start, $pos - $start) . "\n";
			$html = substr($html, 0, $start) . substr($html, $pos);
			$offset = $start;
		}
		return $out;
	}
}
