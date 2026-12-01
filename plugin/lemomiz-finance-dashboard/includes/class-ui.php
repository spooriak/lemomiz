<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_UI {
	private static function paths() {
		return [
			'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
			'minus' => '<path d="M5 12h14"/>',
			'check' => '<path d="M20 6 9 17l-5-5"/>',
			'check-all' => '<path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/>',
			'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
			'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
			'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
			'edit' => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/>',
			'trash' =>
				'<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
			'refresh' => '<path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/>',
			'download' =>
				'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
			'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
			'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
			'logout' =>
				'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
			'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
			'external' =>
				'<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
			'chevron' => '<path d="m6 9 6 6 6-6"/>',
			'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
			'wallet' =>
				'<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
			'calendar' =>
				'<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
			'bank' =>
				'<path d="M3 22h18"/><path d="M6 18v-7"/><path d="M10 18v-7"/><path d="M14 18v-7"/><path d="M18 18v-7"/><path d="M12 2 20 7H4z"/>',
			'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
			'bag' =>
				'<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
			'repeat' =>
				'<path d="m17 2 4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="m7 22-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/>',
			'alert' =>
				'<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
			'user' => '<circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/>',
			'transfer' => '<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
			'receipt' =>
				'<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
			'trend-down' => '<path d="m22 17-8.5-8.5-5 5L2 7"/><path d="M16 17h6v-6"/>',
			'list' =>
				'<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>',
			'car' =>
				'<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
			'laptop' => '<rect width="18" height="12" x="3" y="4" rx="2"/><path d="M2 20h20"/>',
			'zap' => '<path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>',
			'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
			'move' =>
				'<path d="M12 3v12"/><path d="m8 7 4-4 4 4"/><path d="M20 14v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-5"/>',
			'link' =>
				'<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
			'copy' =>
				'<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
			'key' => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="M21 2l-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>',
			'users' =>
				'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
			'package' =>
				'<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
			'settings' =>
				'<path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>',
			'store' =>
				'<path d="M3 9 4.5 4h15L21 9"/><path d="M3 9h18v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0Z"/><path d="M5 13v8h14v-8"/>',
			'chart' =>
				'<path d="M3 3v18h18"/><path d="M7 15v2"/><path d="M11 11v6"/><path d="M15 7v10"/><path d="M19 12v5"/>'
		];
	}
	public static function commitment_icons() {
		return [
			'bank' => 'وام بانکی',
			'home' => 'اجاره',
			'store' => 'مغازه / کارگاه',
			'bag' => 'قسط خرید',
			'car' => 'خودرو',
			'laptop' => 'تجهیزات',
			'repeat' => 'اشتراک / سرویس',
			'zap' => 'قبوض',
			'shield' => 'بیمه',
			'user' => 'قرض شخصی',
			'wallet' => 'سایر'
		];
	}
	public static function popup_art($icon) {
		$k = '#1f2440';
		$y = '#f6c64e';
		$g = '#8ee3a8';
		$cr = '#ff8f7e';
		$ill = [
			'wallet' =>
				'<g transform="rotate(-16 100 112)"><rect x="66" y="62" width="70" height="38" rx="3" fill="' .
				$g .
				'"/><rect x="66" y="62" width="70" height="38" rx="3"/><circle cx="101" cy="81" r="9"/><path d="M73 69v6M129 93v-6"/><rect x="48" y="90" width="92" height="60" rx="13" fill="#fff"/><path d="M140 108h-20a9 9 0 0 0 0 18h20z" fill="' .
				$y .
				'"/><circle cx="121" cy="117" r="3.2" fill="#fff"/><path d="M56 98c18-6 44-6 70 0" opacity=".35"/></g><path d="M150 54c6-6 14-8 20-6M156 64c6-2 12-1 16 2"/>',
			'bank' =>
				'<path d="M48 82 100 54l52 28z" fill="#fff"/><path d="M48 82h104"/><circle cx="100" cy="70" r="6" fill="' .
				$y .
				'"/><path d="M60 90v44M80 90v44M120 90v44M140 90v44"/><rect x="52" y="86" width="96" height="6" rx="2" fill="#fff"/><rect x="46" y="134" width="108" height="10" rx="3" fill="#fff"/><path d="M100 96v30"/><circle cx="148" cy="144" r="13" fill="' .
				$y .
				'"/><path d="M148 138v12M144 141h6a2.5 2.5 0 0 1 0 5h-4a2.5 2.5 0 0 0 0 5h6"/>',
			'calendar' =>
				'<rect x="52" y="60" width="96" height="88" rx="12" fill="#fff"/><path d="M52 82h96" /><path d="M52 72a12 12 0 0 1 12-12h72a12 12 0 0 1 12 12v10H52z" fill="' .
				$y .
				'"/><path d="M76 52v16M124 52v16"/><g fill="' .
				$k .
				'" stroke="none"><circle cx="72" cy="98" r="2.6"/><circle cx="92" cy="98" r="2.6"/><circle cx="112" cy="98" r="2.6"/><circle cx="72" cy="116" r="2.6"/><circle cx="112" cy="116" r="2.6"/><circle cx="132" cy="116" r="2.6"/><circle cx="72" cy="134" r="2.6"/><circle cx="92" cy="134" r="2.6"/></g><circle cx="92" cy="116" r="9" fill="' .
				$g .
				'"/><path d="m88 116 3 3 5-6"/>',
			'receipt' =>
				'<path d="M62 50h76v96l-9-6-10 6-9-6-10 6-10-6-9 6-10-6-9 6z" fill="#fff"/><path d="M76 72h48M76 86h48M76 100h30"/><path d="M76 118h20" opacity=".5"/><circle cx="128" cy="124" r="15" fill="' .
				$g .
				'"/><path d="m121 124 5 5 9-10"/>',
			'package' =>
				'<path d="m100 54 46 22v50l-46 22-46-22V76z" fill="#fff"/><path d="m54 76 46 22 46-22M100 98v50"/><path d="m77 65 46 22v16l-10 5V92L67 70z" fill="' .
				$y .
				'"/><path d="M64 118l14 7"/>',
			'settings' =>
				'<path d="m100 52 9 4 4 11 11 4 10-5 8 8-5 10 4 11 11 4v12l-11 4-4 11 5 10-8 8-10-5-11 4-4 11-9 4-9-4-4-11-11-4-10 5-8-8 5-10-4-11-11-4V98l11-4 4-11-5-10 8-8 10 5 11-4 4-11z" fill="#fff"/><circle cx="100" cy="104" r="17" fill="' .
				$y .
				'"/><circle cx="100" cy="104" r="6" fill="#fff"/>',
			'store' =>
				'<path d="M58 92v56h84V92" fill="#fff"/><path d="M52 72h96l-4-16H56z" fill="#fff"/><path d="M52 72h16v6a8 8 0 0 1-16 0zM84 72h16v6a8 8 0 0 1-16 0zM116 72h16v6a8 8 0 0 1-16 0z" fill="' .
				$cr .
				'"/><path d="M68 72h16v6a8 8 0 0 1-16 0zM100 72h16v6a8 8 0 0 1-16 0zM132 72h16v6a8 8 0 0 1-16 0z" fill="#fff"/><rect x="88" y="112" width="24" height="36" rx="3" fill="#fff"/><rect x="64" y="104" width="16" height="16" rx="2"/><rect x="120" y="104" width="16" height="16" rx="2"/><circle cx="106" cy="131" r="1.8" fill="' .
				$k .
				'"/>',
			'transfer' =>
				'<rect x="44" y="66" width="62" height="40" rx="8" fill="#fff"/><path d="M44 80h62"/><path d="M52 96h16" /><rect x="94" y="100" width="62" height="40" rx="8" fill="' .
				$g .
				'"/><circle cx="125" cy="120" r="8" fill="#fff"/><path d="M118 60c18-6 34 2 40 16"/><path d="m152 70 6 6 6-7"/><path d="M82 146c-18 6-34-2-40-16"/><path d="m48 136-6-6-6 7"/>',
			'users' =>
				'<circle cx="72" cy="78" r="20" fill="#fff"/><circle cx="72" cy="74" r="8" fill="' .
				$cr .
				'"/><path d="M58 92c4-8 24-8 28 0"/><circle cx="132" cy="70" r="14" fill="#fff"/><circle cx="132" cy="67" r="5.5" fill="' .
				$cr .
				'"/><path d="M122 79c3-5 17-5 20 0"/><rect x="90" y="96" width="34" height="56" rx="7" fill="#fff"/><rect x="95" y="104" width="24" height="30" rx="2" fill="' .
				$y .
				'"/><path d="M100 112h14M100 120h10"/><circle cx="107" cy="143" r="2.4"/><circle cx="66" cy="138" r="11" fill="#fff"/><circle cx="66" cy="135" r="4"/><path d="M59 144c2-3 12-3 14 0"/>'
		];
		if (!isset($ill[$icon])) {
			return '';
		}
		return '<div class="lmz-popup-art" aria-hidden="true"><svg viewBox="0 0 200 200" width="180" height="180" fill="none" stroke="' .
			$k .
			'" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' .
			'<path d="M70 26A80 80 0 1 1 30 148" stroke-width="1.3"/>' .
			'<circle cx="36" cy="128" r="3" fill="#fff" stroke-width="1.3"/>' .
			$ill[$icon] .
			'</svg></div>';
	}
	public static function gauge($pct, $center, $sub = '', $size = 'md') {
		$pct = max(0, min(100, (float) $pct));
		$r = 80;
		$len = M_PI * $r;
		$on = ($len * $pct) / 100;
		return '<div class="lmz-gauge lmz-gauge-' .
			esc_attr($size) .
			'" role="img" aria-label="' .
			esc_attr($center . ' ' . $sub) .
			'">' .
			'<svg viewBox="0 0 200 112" aria-hidden="true"><path d="M20 100 A80 80 0 0 1 180 100" fill="none" stroke="#fde2e2" stroke-width="18" stroke-linecap="round"/>' .
			($on > 0.5
				? '<path d="M20 100 A80 80 0 0 1 180 100" fill="none" stroke="url(#lmzGaugeG)" stroke-width="18" stroke-linecap="round" stroke-dasharray="' .
					round($on, 2) .
					' ' .
					round($len + 10, 2) .
					'" transform="matrix(-1 0 0 1 200 0)"/>'
				: '') .
			'<defs><linearGradient id="lmzGaugeG" x1="0" x2="1"><stop offset="0" stop-color="#16a34a"/><stop offset="1" stop-color="#16a34a"/></linearGradient></defs></svg>' .
			'<div class="lmz-gauge-center"><b>' .
			esc_html($center) .
			'</b>' .
			('' !== $sub ? '<small>' . esc_html($sub) . '</small>' : '') .
			'</div></div>';
	}
	public static function ring($pct, $center, $sub = '', $px = 132) {
		$pct = max(0, min(100, (float) $pct));
		$r = 52;
		$c = 2 * M_PI * $r;
		$on = ($c * $pct) / 100;
		return '<div class="lmz-ring" style="width:' .
			(int) $px .
			'px;height:' .
			(int) $px .
			'px" role="img" aria-label="' .
			esc_attr($center . ' ' . $sub) .
			'">' .
			'<svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="' .
			$r .
			'" fill="none" stroke="#fde7e7" stroke-width="12"/>' .
			($on > 0.5
				? '<circle cx="60" cy="60" r="' .
					$r .
					'" fill="none" stroke="#16a34a" stroke-width="12" stroke-linecap="round" stroke-dasharray="' .
					round($on, 2) .
					' ' .
					round($c, 2) .
					'" transform="rotate(-90 60 60) matrix(1 0 0 -1 0 120)"/>'
				: '') .
			'</svg><div class="lmz-ring-center"><b>' .
			esc_html($center) .
			'</b>' .
			('' !== $sub ? '<small>' . esc_html($sub) . '</small>' : '') .
			'</div></div>';
	}
	public static function icon($name, $size = 16, $label = '') {
		$p = self::paths();
		if (!isset($p[$name])) {
			return '';
		}
		$a11y =
			'' !== $label ? 'role="img" aria-label="' . esc_attr($label) . '"' : 'aria-hidden="true" focusable="false"';
		return '<svg class="lmz-ico lmz-ico-' .
			esc_attr($name) .
			'" width="' .
			(int) $size .
			'" height="' .
			(int) $size .
			'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" ' .
			$a11y .
			'>' .
			$p[$name] .
			'</svg>';
	}
	public static function info($text, $label = 'توضیح') {
		$text = trim(wp_strip_all_tags((string) $text));
		if ('' === $text) {
			return '';
		}
		return '<button type="button" class="lmz-info" data-tip="' .
			esc_attr($text) .
			'" aria-label="' .
			esc_attr($label . ': ' . $text) .
			'">' .
			self::icon('info', 14) .
			'</button>';
	}
	public static function millions($v) {
		$v = (float) $v / 1000000;
		$abs = abs($v);
		$dec = $abs >= 100 ? 0 : ($abs >= 1 ? 1 : 2);
		$s = number_format($abs, $dec, '.', ',');
		if (false !== strpos($s, '.')) {
			$s = rtrim(rtrim($s, '0'), '.');
		}
		if ('' === $s) {
			$s = '0';
		}
		return ($v < 0 ? '−' : '') . Lemomiz_FD_Jalali::to_persian_digits($s);
	}
	/** Account name with its owner shown as a small tag beside it. */
	public static function account_tag($name, $owner) {
		return '<span class="lmz-acc">' .
			esc_html($name) .
			('' !== (string) $owner ? ' <span class="lmz-acc-tag">' . esc_html($owner) . '</span>' : '') .
			'</span>';
	}
	public static function millions_label($v, $currency = '') {
		if (abs((float) $v) < 1) {
			return '-';
		}
		return self::millions($v) . ' میلیون' . ('' !== $currency ? ' ' . $currency : '');
	}
	public static function tone($tone) {
		$map = [
			'good' => '#16a34a',
			'bad' => '#dc2626',
			'brand' => '#4f46e5',
			'warn' => '#d97706',
			'neutral' => '#8a8fa8',
			'teal' => '#14b8a6',
			'violet' => '#7c3aed'
		];
		return $map[$tone] ?? $tone;
	}
	public static function sparkline($vals, $tone = 'brand', $w = 104, $h = 34) {
		$vals = array_values(array_map('floatval', (array) $vals));
		$n = count($vals);
		if ($n < 2) {
			return '';
		}
		$min = min($vals);
		$max = max($vals);
		$rng = $max - $min > 0 ? $max - $min : 1;
		$pts = [];
		foreach ($vals as $i => $v) {
			$x = round(($i * ($w - 4)) / ($n - 1) + 2, 2);
			$y = round($h - 3 - (($v - $min) / $rng) * ($h - 8), 2);
			$pts[] = $x . ',' . $y;
		}
		$c = self::tone($tone);
		$id = 'lmzsp' . substr(md5(implode('|', $pts) . $tone), 0, 8);
		$end = explode(',', end($pts));
		return '<svg class="lmz-spark" viewBox="0 0 ' .
			$w .
			' ' .
			$h .
			'" width="' .
			$w .
			'" height="' .
			$h .
			'" aria-hidden="true" preserveAspectRatio="none">' .
			'<defs><linearGradient id="' .
			$id .
			'" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="' .
			$c .
			'" stop-opacity=".22"/><stop offset="1" stop-color="' .
			$c .
			'" stop-opacity="0"/></linearGradient></defs>' .
			'<polygon points="2,' .
			$h .
			' ' .
			implode(' ', $pts) .
			' ' .
			($w - 2) .
			',' .
			$h .
			'" fill="url(#' .
			$id .
			')"/>' .
			'<polyline points="' .
			implode(' ', $pts) .
			'" fill="none" stroke="' .
			$c .
			'" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>' .
			'<circle cx="' .
			$end[0] .
			'" cy="' .
			$end[1] .
			'" r="2.6" fill="#fff" stroke="' .
			$c .
			'" stroke-width="1.6"/></svg>';
	}
	public static function delta($v, $invert = false, $pp = false, $suffix = 'نسبت به ماه قبل') {
		if (null === $v) {
			return '<span class="lmz-delta is-flat"><small>' .
				esc_html('بدون داده‌ی ' . str_replace('نسبت به ', '', $suffix)) .
				'</small></span>';
		}
		$v = (float) $v;
		$flat = abs($v) < 1;
		$up = $v > 0;
		$cls = $flat ? 'is-flat' : (($up xor $invert) ? 'is-up' : 'is-down');
		$arw = $flat ? '→' : ($up ? '↑' : '↓');
		$num =
			Lemomiz_FD_Jalali::to_persian_digits(number_format(abs($v), abs($v) < 10 ? 1 : 0)) . ($pp ? ' واحد' : '٪');
		return '<span class="lmz-delta ' .
			$cls .
			'"><b>' .
			$arw .
			' ' .
			esc_html($num) .
			'</b> <small>' .
			esc_html($suffix) .
			'</small></span>';
	}
	public static function bar_list($items, $opts = []) {
		$items = array_values((array) $items);
		if (!$items) {
			return '<p class="lmz-empty-line">' . esc_html($opts['empty'] ?? 'داده‌ای برای نمایش نیست.') . '</p>';
		}
		$max = max(
			1,
			max(
				array_map(function ($i) {
					return abs((float) $i['value']);
				}, $items)
			)
		);
		$total = array_sum(
			array_map(function ($i) {
				return max(0, (float) $i['value']);
			}, $items)
		);
		$pal = ['#4f46e5', '#14b8a6', '#d97706', '#7c3aed', '#0284c7', '#dc2626', '#16a34a', '#5d6386'];
		$h = '<ul class="lmz-barlist">';
		foreach ($items as $k => $it) {
			$v = (float) $it['value'];
			$w = max(1.5, (abs($v) / $max) * 100);
			$c = $it['color'] ?? (!empty($opts['mono']) ? '#4f46e5' : $pal[$k % count($pal)]);
			$pc =
				$total > 0 && empty($opts['no_pct'])
					? Lemomiz_FD_Jalali::to_persian_digits(number_format((max(0, $v) / $total) * 100, 0)) . '٪'
					: '';
			$val = isset($it['display']) ? $it['display'] : Lemomiz_FD_UI::millions_label($v);
			$lbl = esc_html($it['label']);
			if (!empty($it['url'])) {
				$lbl = '<a href="' . esc_url($it['url']) . '">' . $lbl . '</a>';
			}
			$h .=
				'<li><div class="lmz-barlist-top"><span class="lmz-barlist-l">' .
				$lbl .
				(!empty($it['sub']) ? ' <small>' . esc_html($it['sub']) . '</small>' : '') .
				'</span><span class="lmz-barlist-v"><b>' .
				esc_html($val) .
				'</b>' .
				('' !== $pc ? '<small>' . esc_html($pc) . '</small>' : '') .
				'</span></div>' .
				'<div class="lmz-barlist-track"><span style="width:' .
				round($w, 2) .
				'%;background:' .
				esc_attr($c) .
				'"></span></div></li>';
		}
		return $h . '</ul>';
	}
	public static function waterfall($steps) {
		$run = 0.0;
		$rows = [];
		$hi = 0.0;
		$lo = 0.0;
		foreach ($steps as $s) {
			$v = (float) $s['value'];
			if ('total' === $s['type']) {
				$from = 0.0;
				$to = $v;
				$run = $v;
			} else {
				$d = 'minus' === $s['type'] ? -abs($v) : abs($v);
				$from = $run;
				$to = $run + $d;
				$run = $to;
			}
			$hi = max($hi, $from, $to);
			$lo = min($lo, $from, $to);
			$rows[] = [$s, $from, $to];
		}
		$span = max(1, $hi - $lo);
		$h = '<div class="lmz-wf" role="table" aria-label="از درآمد تا سود">';
		foreach ($rows as $row) {
			[$s, $from, $to] = $row;
			$a = ((min($from, $to) - $lo) / $span) * 100;
			$w = max(0.6, (abs($to - $from) / $span) * 100);
			$kind =
				'total' === $s['type']
					? ($to < 0
						? 'is-neg'
						: 'is-total')
					: ('minus' === $s['type']
						? 'is-minus'
						: 'is-plus');
			$amt = abs('total' === $s['type'] ? $to : $to - $from);
			$val =
				$amt < 0.5
					? '-'
					: ('minus' === $s['type'] || ($to < 0 && 'total' === $s['type']) ? '−' : '') .
						Lemomiz_FD_Jalali::money($amt);
			$h .=
				'<div class="lmz-wf-row ' .
				$kind .
				'" role="row"><span class="lmz-wf-l" role="rowheader">' .
				esc_html($s['label']) .
				'</span>' .
				'<span class="lmz-wf-track" role="cell"><span class="lmz-wf-bar" style="inset-inline-start:' .
				round($a, 2) .
				'%;width:' .
				round($w, 2) .
				'%"></span></span>' .
				'<span class="lmz-wf-v" role="cell">' .
				esc_html($val) .
				'</span></div>';
		}
		return $h . '</div>';
	}
	public static function period_picker($view, $jy, $jm, $extra = [], $with_month = true) {
		[$cy] = Lemomiz_FD_Jalali::current_shamsi();
		$years = array_unique(
			array_merge(
				range((int) $cy, (int) $cy - 5),
				array_map('intval', (array) Lemomiz_FD_Calculator::data_years())
			)
		);
		rsort($years);
		$h =
			'<form method="get" class="lmz-period-pick" action="' .
			esc_url(admin_url('admin.php')) .
			'">' .
			'<input type="hidden" name="page" value="' .
			esc_attr(LEMOMIZ_FD_SLUG) .
			'"><input type="hidden" name="view" value="' .
			esc_attr($view) .
			'">';
		foreach ($extra as $k => $v) {
			$h .= '<input type="hidden" name="' . esc_attr($k) . '" value="' . esc_attr($v) . '">';
		}
		$h .= self::icon('calendar', 15);
		if ($with_month) {
			$h .= '<select name="jm" class="lmz-select" aria-label="ماه">';
			foreach (Lemomiz_FD_Jalali::$months as $n => $l) {
				$h .=
					'<option value="' .
					(int) $n .
					'"' .
					selected((int) $jm, (int) $n, false) .
					'>' .
					esc_html($l) .
					'</option>';
			}
			$h .= '</select>';
		} else {
			$h .= '<input type="hidden" name="jm" value="' . (int) $jm . '">';
		}
		$h .= '<select name="jy" class="lmz-select" aria-label="سال">';
		foreach ($years as $y) {
			$h .=
				'<option value="' .
				(int) $y .
				'"' .
				selected((int) $jy, (int) $y, false) .
				'>' .
				esc_html(Lemomiz_FD_Jalali::to_persian_digits($y)) .
				'</option>';
		}
		return $h .
			'</select><button type="submit" class="lmz-btn lmz-btn-sm lmz-period-apply">' .
			self::icon('check', 14) .
			'<span>نمایش</span></button></form>';
	}
}
