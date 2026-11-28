<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Jalali {
	public static $months = [
		1 => 'فروردین',
		2 => 'اردیبهشت',
		3 => 'خرداد',
		4 => 'تیر',
		5 => 'مرداد',
		6 => 'شهریور',
		7 => 'مهر',
		8 => 'آبان',
		9 => 'آذر',
		10 => 'دی',
		11 => 'بهمن',
		12 => 'اسفند'
	];
	public static function jalali_to_gregorian($jy, $jm, $jd) {
		$jy = (int) $jy;
		$jm = (int) $jm;
		$jd = (int) $jd;
		$jy += 1595;
		$days =
			-355668 +
			365 * $jy +
			intdiv($jy, 33) * 8 +
			intdiv(($jy % 33) + 3, 4) +
			$jd +
			($jm < 7 ? ($jm - 1) * 31 : ($jm - 7) * 30 + 186);
		$gy = 400 * intdiv($days, 146097);
		$days %= 146097;
		if ($days > 36524) {
			$gy += 100 * intdiv(--$days, 36524);
			$days %= 36524;
			if ($days >= 365) {
				$days++;
			}
		}
		$gy += 4 * intdiv($days, 1461);
		$days %= 1461;
		if ($days > 365) {
			$gy += intdiv($days - 1, 365);
			$days = ($days - 1) % 365;
		}
		$gd = $days + 1;
		$sal_a = [
			0,
			31,
			($gy % 4 === 0 && $gy % 100 !== 0) || $gy % 400 === 0 ? 29 : 28,
			31,
			30,
			31,
			30,
			31,
			31,
			30,
			31,
			30,
			31
		];
		$gm = 0;
		while ($gm < 13 && $gd > $sal_a[$gm]) {
			$gd -= $sal_a[$gm];
			$gm++;
		}
		return [$gy, $gm, $gd];
	}
	public static function gregorian_to_jalali($gy, $gm, $gd) {
		$gy = (int) $gy;
		$gm = (int) $gm;
		$gd = (int) $gd;
		$g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
		$gy2 = $gm > 2 ? $gy + 1 : $gy;
		$days =
			355666 +
			365 * $gy +
			intdiv($gy2 + 3, 4) -
			intdiv($gy2 + 99, 100) +
			intdiv($gy2 + 399, 400) +
			$gd +
			$g_d_m[$gm - 1];
		$jy = -1595 + 33 * intdiv($days, 12053);
		$days %= 12053;
		$jy += 4 * intdiv($days, 1461);
		$days %= 1461;
		if ($days > 365) {
			$jy += intdiv($days - 1, 365);
			$days = ($days - 1) % 365;
		}
		if ($days < 186) {
			$jm = 1 + intdiv($days, 31);
			$jd = 1 + ($days % 31);
		} else {
			$jm = 7 + intdiv($days - 186, 30);
			$jd = 1 + (($days - 186) % 30);
		}
		return [$jy, $jm, $jd];
	}
	public static function shamsi_month_range($jy, $jm) {
		$jy = (int) $jy;
		$jm = (int) $jm;
		[$gy1, $gm1, $gd1] = self::jalali_to_gregorian($jy, $jm, 1);
		$next_jm = $jm + 1;
		$next_jy = $jy;
		if ($next_jm > 12) {
			$next_jm = 1;
			$next_jy++;
		}
		[$gy2, $gm2, $gd2] = self::jalali_to_gregorian($next_jy, $next_jm, 1);
		$start = sprintf('%04d-%02d-%02d 00:00:00', $gy1, $gm1, $gd1);
		$end_t = mktime(0, 0, 0, $gm2, $gd2, $gy2) - 1;
		$end = gmdate('Y-m-d H:i:s', $end_t);
		return ['start' => $start, 'end' => $end];
	}
	public static function shamsi_year_range($jy) {
		$jy = (int) $jy;
		$first = self::shamsi_month_range($jy, 1);
		$last = self::shamsi_month_range($jy, 12);
		return ['start' => $first['start'], 'end' => $last['end']];
	}
	public static function to_shamsi_string($gregorian_date, $with_persian_digits = true) {
		if (empty($gregorian_date) || '0000-00-00' === $gregorian_date) {
			return '-';
		}
		$ts = strtotime($gregorian_date);
		if (!$ts) {
			return esc_html($gregorian_date);
		}
		[$jy, $jm, $jd] = self::gregorian_to_jalali(gmdate('Y', $ts), gmdate('n', $ts), gmdate('j', $ts));
		$out = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
		return $with_persian_digits ? self::to_persian_digits($out) : $out;
	}
	public static function shamsi_input_to_gregorian($input) {
		$input = Lemomiz_FD_Security::to_latin_digits(trim((string) $input));
		$input = str_replace(['-', '.'], '/', $input);
		$parts = explode('/', $input);
		if (count($parts) === 3 && (int) $parts[0] > 1200) {
			[$gy, $gm, $gd] = self::jalali_to_gregorian((int) $parts[0], (int) $parts[1], (int) $parts[2]);
			return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
		}
		$ts = $input ? strtotime($input) : time();
		return $ts ? gmdate('Y-m-d', $ts) : gmdate('Y-m-d');
	}
	public static function to_persian_digits($string) {
		$en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
		$fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
		return str_replace($en, $fa, (string) $string);
	}
	public static function money($amount) {
		$amount = round((float) $amount, 1);
		$dec = abs($amount - round($amount)) >= 0.05 ? 1 : 0;
		$str = number_format($amount, $dec, '.', ',');
		return self::to_persian_digits($str);
	}
	public static function current_shamsi() {
		$ts = current_time('timestamp');
		return self::gregorian_to_jalali(gmdate('Y', $ts), gmdate('n', $ts), gmdate('j', $ts));
	}
}
