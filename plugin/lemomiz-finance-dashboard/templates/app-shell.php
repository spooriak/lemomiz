<?php
if (!defined('ABSPATH')) {
	exit();
}
$view = $ctx['view'];
$menu = $ctx['menu'];
$jy = $ctx['jy'];
$jm = $ctx['jm'];
$refresh_url = wp_nonce_url(
	Lemomiz_FD_Admin_App::view_url($view, $jy, $jm, ['lmz_refresh' => 1]),
	Lemomiz_FD_Security::NONCE_ACTION
);
$notifs = Lemomiz_FD_Notifications::active('notifications' === $view);
$rmap = Lemomiz_FD_Notifications::read_map();
$unread = 0;
foreach ($notifs as $n) {
	if (!isset($rmap[$n['key']])) {
		$unread++;
	}
}
$logo_id = (int) Lemomiz_FD_Settings::get('logo_id', 0);
$logo_url = $logo_id ? wp_get_attachment_image_url($logo_id, 'medium') : '';
?>
<div class="lmz-app" dir="rtl">

	<aside class="lmz-sidebar" id="lmz-sidebar">
		<div class="lmz-brand">
			<?php if ($logo_url): ?>
				<img class="lmz-brand-logo" src="<?php echo esc_url($logo_url); ?>" alt="لوگو">
			<?php else: ?>
				<span class="lmz-brand-mark">L</span>
			<?php endif; ?>
			<div>
				<strong>مالی لمومیز</strong>
				<small>Finance Dashboard</small>
			</div>
		</div>
		<nav class="lmz-nav" aria-label="منوی مالی لمومیز">
			<?php foreach ($menu as $slug => $item):

   	$kids = (array) ($item['children'] ?? []);
   	$grp_on = $view === $slug;
   	foreach ($kids as $ch) {
   		if ($ch[1] === $view) {
   			$grp_on = true;
   		}
   	}
   	$first = $kids
   		? Lemomiz_FD_Admin_App::view_url($kids[0][1], null, null, $kids[0][2])
   		: Lemomiz_FD_Admin_App::view_url($slug);
   	?>
				<?php if ($kids): ?>
					<div class="lmz-nav-group <?php echo $grp_on ? 'is-open' : ''; ?>">
						<div class="lmz-nav-row">
							<a class="lmz-nav-item <?php echo $grp_on ? 'is-active' : ''; ?> has-kids" href="<?php echo esc_url(
 	$first
 ); ?>" <?php echo $grp_on ? 'aria-current="page"' : ''; ?>>
								<span class="lmz-nav-icon" aria-hidden="true"><?php echo Lemomiz_FD_UI::icon($item[1], 18); ?></span>
								<span class="lmz-nav-text"><?php echo esc_html($item[0]); ?></span>
							</a>
							<button type="button" class="lmz-nav-caret" aria-expanded="<?php echo $grp_on
       	? 'true'
       	: 'false'; ?>" aria-controls="lmz-sub-<?php echo esc_attr($slug); ?>" aria-label="<?php echo esc_attr(
	'زیرمنوی ' . $item[0]
); ?>"><?php echo Lemomiz_FD_UI::icon('chevron', 16); ?></button>
						</div>
						<div class="lmz-nav-sub" id="lmz-sub-<?php echo esc_attr($slug); ?>" <?php echo $grp_on ? '' : 'hidden'; ?>>
							<?php foreach ($kids as $ch):
       	$ch_on = Lemomiz_FD_Admin_App::child_is_current($ch); ?>
								<a class="lmz-nav-subitem <?php echo $ch_on ? 'is-active' : ''; ?>" href="<?php echo esc_url(
	Lemomiz_FD_Admin_App::view_url($ch[1], null, null, $ch[2])
); ?>" <?php echo $ch_on ? 'aria-current="page"' : ''; ?>>
									<?php echo esc_html($ch[0]); ?>
									<?php if ('notifications' === $ch[1] && $unread > 0): ?><span class="lmz-nav-badge lmz-notif-count"><?php echo esc_html(
	Lemomiz_FD_Jalali::to_persian_digits($unread)
); ?></span><?php endif; ?>
								</a>
							<?php
       endforeach; ?>
						</div>
					</div>
				<?php else: ?>
					<a class="lmz-nav-item <?php echo $grp_on ? 'is-active' : ''; ?>" href="<?php echo esc_url(
	$first
); ?>" <?php echo $grp_on ? 'aria-current="page"' : ''; ?>>
						<span class="lmz-nav-icon" aria-hidden="true"><?php echo Lemomiz_FD_UI::icon($item[1], 18); ?></span>
						<span class="lmz-nav-text"><?php echo esc_html($item[0]); ?></span>
					</a>
				<?php endif; ?>
			<?php
   endforeach; ?>
		</nav>
		<div class="lmz-sidebar-foot"><span>نسخه‌ی افزونه</span><b>v<?php echo esc_html(LEMOMIZ_FD_VERSION); ?></b></div>
	</aside>

	<div class="lmz-main">

		<header class="lmz-header">
			<div class="lmz-header-title">
				<button type="button" class="lmz-sidebar-toggle" id="lmz-sidebar-toggle" aria-label="منو" aria-controls="lmz-sidebar">☰</button>
				<h1><?php echo esc_html(Lemomiz_FD_Admin_App::view_label($view)); ?></h1>
			</div>
			<div class="lmz-header-tools">
				<div class="lmz-bell-wrap">
					<button type="button" class="lmz-btn lmz-btn-light lmz-bell <?php echo $unread
     	? 'has-unread'
     	: ''; ?>" id="lmz-bell" aria-haspopup="true" aria-expanded="false" aria-controls="lmz-bell-pop" aria-label="<?php echo esc_attr(
	'اعلانات' . ($unread ? '، ' . Lemomiz_FD_Jalali::to_persian_digits($unread) . ' خوانده‌نشده' : '')
); ?>" title="اعلانات">
						<?php echo Lemomiz_FD_UI::icon('bell', 18); ?>
						<span class="lmz-bell-dot lmz-notif-count" <?php echo $unread ? '' : 'hidden'; ?>><?php echo esc_html(
	Lemomiz_FD_Jalali::to_persian_digits($unread)
); ?></span>
					</button>
					<div class="lmz-bell-pop" id="lmz-bell-pop" role="dialog" aria-label="اعلانات" hidden>
						<div class="lmz-bell-head">
							<b>اعلانات</b>
							<button type="button" class="lmz-link-btn lmz-notif-all" <?php echo $unread
       	? ''
       	: 'hidden'; ?>><?php echo Lemomiz_FD_UI::icon('check-all', 14); ?> همه خوانده شد</button>
						</div>
						<div class="lmz-bell-list">
							<?php if (empty($notifs)): ?>
								<p class="lmz-bell-empty"><?php echo Lemomiz_FD_UI::icon('check-circle', 22); ?><span>اعلان فعالی ندارید.</span></p>
							<?php else: ?>
								<?php foreach (array_slice($notifs, 0, 12) as $n):
        	include LEMOMIZ_FD_DIR . 'templates/partials/notif-item.php';
        endforeach; ?>
							<?php endif; ?>
						</div>
						<a class="lmz-bell-foot" href="<?php echo esc_url(
      	Lemomiz_FD_Admin_App::view_url('notifications')
      ); ?>">مشاهده‌ی همه‌ی اعلانات<?php echo count($notifs) > 12
	? ' (' . esc_html(Lemomiz_FD_Jalali::to_persian_digits(count($notifs))) . ')'
	: ''; ?></a>
					</div>
				</div>
				<a href="<?php echo esc_url(
    	$refresh_url
    ); ?>" class="lmz-btn lmz-btn-light lmz-btn-iconic" title="پاک‌سازی کش و بروزرسانی"><?php echo Lemomiz_FD_UI::icon(
	'refresh'
); ?><span class="lmz-btn-text">بروزرسانی</span></a>
				<a href="<?php echo esc_url(
    	Lemomiz_FD_Admin_App::view_url('backup')
    ); ?>" class="lmz-btn lmz-btn-light lmz-btn-iconic" title="پشتیبان‌گیری و خروجی"><?php echo Lemomiz_FD_UI::icon(
	'download'
); ?><span class="lmz-btn-text">خروجی</span></a>
				<?php $in_app = Lemomiz_FD_Admin_App::in_app(); ?>
				<a href="<?php echo esc_url(
    	wp_logout_url(Lemomiz_FD_Pwa::app_url())
    ); ?>" class="lmz-btn lmz-btn-back lmz-btn-iconic lmz-app-logout <?php echo $in_app
	? ''
	: 'lmz-only-app'; ?>" title="خروج از حساب" aria-label="خروج از حساب"><?php echo Lemomiz_FD_UI::icon(
	'logout'
); ?><span class="lmz-btn-text">خروج</span></a>
				<?php if (!$in_app): ?>
					<a href="<?php echo esc_url(
     	admin_url()
     ); ?>" class="lmz-btn lmz-btn-back lmz-btn-iconic lmz-only-web" title="بازگشت به پنل وردپرس"><?php echo Lemomiz_FD_UI::icon(
	'arrow-left'
); ?><span class="lmz-btn-text">بازگشت به وردپرس</span></a>
				<?php endif; ?>
			</div>
		</header>



		<main class="lmz-content">
			<div id="lmz-toast" class="lmz-toast" hidden></div>
			<div id="lmz-modal-root"></div>
			<?php
   $template = LEMOMIZ_FD_DIR . 'templates/' . $view . '.php';
   if (file_exists($template)) {
   	if (Lemomiz_FD_Admin_App::uses_month_tabs($view)) {
   		echo Lemomiz_FD_Admin_App::render_month_panes($template, $ctx);
   	} else {
   		echo Lemomiz_FD_Admin_App::render_plain($template, $ctx);
   	}
   } else {
   	echo '<p>صفحه یافت نشد.</p>';
   }
   ?>
		</main>

		<?php $tabs = [
  	['dashboard', 'داشبورد', 'home', ['dashboard', 'notifications']],
  	['sales', 'سفارشات', 'bag', ['sales', 'customers']],
  	['expenses', 'پرداخت‌ها', 'wallet', ['expenses', 'loans']],
  	['finspace', 'حساب‌ها', 'users', ['finspace', 'gateways']]
  ]; ?>
		<nav class="lmz-tabbar" aria-label="منوی سریع">
			<?php foreach ($tabs as $tb): ?>
				<a class="lmz-tabbar-item <?php echo in_array($view, $tb[3], true) ? 'is-active' : ''; ?>" href="<?php echo esc_url(
	Lemomiz_FD_Admin_App::view_url($tb[0])
); ?>"<?php echo in_array($view, $tb[3], true) ? ' aria-current="page"' : ''; ?>><?php echo Lemomiz_FD_UI::icon(
	$tb[2],
	22
); ?><span><?php echo esc_html($tb[1]); ?></span></a>
			<?php endforeach; ?>
			<button type="button" class="lmz-tabbar-item lmz-tabbar-menu" aria-controls="lmz-sidebar"><?php echo Lemomiz_FD_UI::icon(
   	'list',
   	22
   ); ?><span>همه</span></button>
		</nav>

		<footer class="lmz-footer">
			<span>Lemomiz Finance Dashboard v<?php echo esc_html(LEMOMIZ_FD_VERSION); ?></span>
			<span>افزونه فقط در پنل مدیریت اجرا می‌شود و فرانت‌اند سایت را تحت تأثیر قرار نمی‌دهد.</span>
		</footer>
	</div>
</div>
