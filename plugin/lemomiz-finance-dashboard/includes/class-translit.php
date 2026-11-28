<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Translit {
	const ZWNJ = "\u{200C}";
	private static function names() {
		static $map = null;
		if (null !== $map) {
			return $map;
		}
		$groups = [
			'محمد' => 'mohammad,mohamad,muhammad,mohammed,mohamed,mamad,mmd',
			'علی' => 'ali',
			'رضا' => 'reza',
			'حسین' => 'hossein,hosein,hussein,hosain,hossain,husein',
			'حسن' => 'hassan,hasan',
			'مهدی' => 'mehdi,mahdi',
			'امیر' => 'amir',
			'احمد' => 'ahmad',
			'محمود' => 'mahmoud,mahmood,mahmud',
			'مصطفی' => 'mostafa,mustafa',
			'مرتضی' => 'morteza',
			'مجتبی' => 'mojtaba',
			'جواد' => 'javad',
			'جعفر' => 'jafar,jaafar',
			'کاظم' => 'kazem',
			'قاسم' => 'ghasem,qasem,gasem',
			'هادی' => 'hadi',
			'سعید' => 'saeed,saeid,said,saied',
			'وحید' => 'vahid',
			'حمید' => 'hamid',
			'مجید' => 'majid',
			'سجاد' => 'sajad,sajjad',
			'میلاد' => 'milad',
			'امید' => 'omid',
			'پویا' => 'pouya,pooya,puya',
			'پوریا' => 'pouria,pooria,pourya,pooriya',
			'پدرام' => 'pedram',
			'آرش' => 'arash',
			'بهرام' => 'bahram',
			'بهزاد' => 'behzad',
			'بهنام' => 'behnam',
			'بابک' => 'babak',
			'داریوش' => 'dariush,daryoush,dariush',
			'کوروش' => 'kourosh,kurosh,koorosh,cyrus',
			'سیاوش' => 'siavash,siyavash',
			'فرهاد' => 'farhad',
			'فرشاد' => 'farshad',
			'فرزاد' => 'farzad',
			'شهرام' => 'shahram',
			'شهاب' => 'shahab',
			'کامران' => 'kamran',
			'کیوان' => 'keyvan,kayvan,kivan',
			'نیما' => 'nima',
			'سینا' => 'sina',
			'آرمان' => 'arman',
			'آرین' => 'arian,aryan',
			'ایمان' => 'iman',
			'احسان' => 'ehsan',
			'محسن' => 'mohsen',
			'یاسر' => 'yaser,yasser',
			'یوسف' => 'yousef,yusef,yousof,yusuf,youssef',
			'ابراهیم' => 'ebrahim,ibrahim',
			'اسماعیل' => 'esmaeil,esmail,ismail,esmaeel',
			'عباس' => 'abbas,abas',
			'اکبر' => 'akbar',
			'اصغر' => 'asghar',
			'رسول' => 'rasoul,rasool,rasul',
			'مسعود' => 'masoud,masood,masud',
			'منصور' => 'mansour,mansoor,mansur',
			'ناصر' => 'naser,nasser',
			'نادر' => 'nader',
			'جمشید' => 'jamshid',
			'فریدون' => 'fereydoun,fereidoun,fereydoon',
			'هومن' => 'hooman,houman',
			'سهیل' => 'soheil,sohail',
			'سامان' => 'saman',
			'سروش' => 'soroush,sorush,soroosh',
			'رامین' => 'ramin',
			'مازیار' => 'maziar,maziyar',
			'متین' => 'matin',
			'طاها' => 'taha',
			'یاسین' => 'yasin',
			'امین' => 'amin',
			'محمدرضا' => 'mohammadreza,mohamadreza',
			'علیرضا' => 'alireza',
			'حمیدرضا' => 'hamidreza',
			'غلامرضا' => 'gholamreza',
			'غلام' => 'gholam',
			'عرفان' => 'erfan',
			'عماد' => 'emad',
			'عادل' => 'adel',
			'حامد' => 'hamed',
			'شایان' => 'shayan',
			'کیان' => 'kian,kiyan',
			'بردیا' => 'bardia,bardiya',
			'آیدین' => 'aydin',
			'رحیم' => 'rahim',
			'کریم' => 'karim',
			'جلال' => 'jalal',
			'کمال' => 'kamal',
			'جمال' => 'jamal',
			'صادق' => 'sadegh,sadeq',
			'باقر' => 'bagher,baqer',
			'تقی' => 'taghi,taqi',
			'نقی' => 'naghi,naqi',
			'فاطمه' => 'fatemeh,fatima,fateme,fatemah',
			'زهرا' => 'zahra',
			'مریم' => 'maryam,mariam',
			'زینب' => 'zeinab,zeynab,zaynab',
			'سارا' => 'sara,sarah',
			'نرگس' => 'narges',
			'معصومه' => 'masoumeh,masoome,masoumeh,masume',
			'لیلا' => 'leila,leyla,layla',
			'مینا' => 'mina',
			'نازنین' => 'nazanin',
			'نیلوفر' => 'niloufar,niloofar,nilufar',
			'الهام' => 'elham',
			'الناز' => 'elnaz',
			'مهسا' => 'mahsa',
			'مهناز' => 'mahnaz',
			'شیرین' => 'shirin',
			'نسرین' => 'nasrin',
			'پریسا' => 'parisa',
			'پریا' => 'parya,paria',
			'پرستو' => 'parastoo,parastou',
			'سمیرا' => 'samira',
			'سمانه' => 'samaneh,samane',
			'سپیده' => 'sepideh,sepide',
			'شیما' => 'shima',
			'شادی' => 'shadi',
			'هانیه' => 'haniyeh,hanieh,hanie',
			'حدیث' => 'hadis',
			'آزاده' => 'azadeh',
			'آتنا' => 'atena,athena',
			'آیدا' => 'aida,ayda',
			'آناهیتا' => 'anahita',
			'ترانه' => 'taraneh',
			'تینا' => 'tina',
			'غزل' => 'ghazal',
			'یاسمن' => 'yasaman,yasamin,yasmin',
			'نگار' => 'negar',
			'نگین' => 'negin',
			'رویا' => 'roya',
			'رعنا' => 'rana',
			'فرزانه' => 'farzaneh',
			'فریبا' => 'fariba',
			'فرشته' => 'fereshteh',
			'زهره' => 'zohreh,zohre',
			'منیژه' => 'manijeh,manizheh',
			'مژگان' => 'mojgan,mozhgan',
			'ملیکا' => 'melika',
			'هستی' => 'hasti',
			'کیمیا' => 'kimia,kimiya',
			'ستاره' => 'setareh',
			'شقایق' => 'shaghayegh',
			'طاهره' => 'tahereh',
			'عاطفه' => 'atefeh,atefe',
			'سحر' => 'sahar',
			'بهاره' => 'bahareh',
			'بهار' => 'bahar',
			'سوگند' => 'sogand,soogand',
			'دنیا' => 'donya,dunya',
			'محدثه' => 'mohadeseh,mohaddeseh',
			'ریحانه' => 'reyhaneh,reihaneh',
			'کبری' => 'kobra',
			'صغری' => 'soghra',
			'اکرم' => 'akram',
			'اعظم' => 'azam',
			'ثریا' => 'soraya',
			'پروین' => 'parvin',
			'گلناز' => 'golnaz',
			'گل' => 'gol',
			'مهرنوش' => 'mehrnoosh,mehrnoush',
			'مهر' => 'mehr',
			'ماه' => 'mah',
			'نوری' => 'nouri,noori',
			'نور' => 'nour,noor',
			'جان' => 'jan',
			'خان' => 'khan',
			'کرمان' => 'kerman',
			'شیراز' => 'shiraz',
			'تهران' => 'tehran',
			'اصفهان' => 'esfahan,isfahan',
			'تبریز' => 'tabriz',
			'قزوین' => 'ghazvin,qazvin',
			'یزد' => 'yazd',
			'کاشان' => 'kashan',
			'رشت' => 'rasht',
			'موسوی' => 'mousavi,moosavi,musavi',
			'حسینی' => 'hosseini,hoseini,husseini',
			'رضایی' => 'rezaei,rezaee,rezaie,rezayi',
			'جعفری' => 'jafari',
			'صادقی' => 'sadeghi',
			'رحیمی' => 'rahimi',
			'کریمی' => 'karimi',
			'هاشمی' => 'hashemi',
			'قاسمی' => 'ghasemi,qasemi',
			'محمدی' => 'mohammadi,mohamadi',
			'احمدی' => 'ahmadi',
			'نوروزی' => 'norouzi,nowruzi,noroozi',
			'کاظمی' => 'kazemi',
			'طاهری' => 'taheri',
			'سلطانی' => 'soltani',
			'رستمی' => 'rostami',
			'اکبری' => 'akbari',
			'عباسی' => 'abbasi,abasi',
			'یزدانی' => 'yazdani',
			'شریفی' => 'sharifi',
			'جمالی' => 'jamali',
			'زارعی' => 'zarei,zareie,zarei',
			'نجفی' => 'najafi',
			'تهرانی' => 'tehrani',
			'شیرازی' => 'shirazi',
			'اصفهانی' => 'esfahani,isfahani',
			'میرزایی' => 'mirzaei,mirzaee,mirzaie',
			'خسروی' => 'khosravi',
			'بهرامی' => 'bahrami',
			'قربانی' => 'ghorbani,qorbani',
			'امیری' => 'amiri',
			'حیدری' => 'heydari,heidari',
			'صفری' => 'safari',
			'جلالی' => 'jalali',
			'کیانی' => 'kiani,kiyani',
			'مرادی' => 'moradi',
			'فرهادی' => 'farhadi',
			'نظری' => 'nazari',
			'اسدی' => 'asadi',
			'بیگی' => 'beigi,beygi',
			'شجاعی' => 'shojaei,shojaee',
			'افشار' => 'afshar',
			'نیک' => 'nik',
			'دوست' => 'doost,dust',
			'خلیلی' => 'khalili',
			'ملکی' => 'maleki',
			'شاه' => 'shah',
			'پاک' => 'pak',
			'غزاله' => 'ghazaleh,ghazale',
			'شهرزاد' => 'shahrzad',
			'کسری' => 'kasra',
			'ارسلان' => 'arsalan',
			'بهروز' => 'behrouz,behrooz,behruz',
			'درسا' => 'dorsa',
			'گلنوش' => 'golnoosh,golnoush',
			'سپهر' => 'sepehr',
			'شاهین' => 'shahin',
			'نسیم' => 'nasim',
			'هدی' => 'hoda',
			'مونا' => 'mona',
			'الهه' => 'elaheh,elahe',
			'رها' => 'raha',
			'هلیا' => 'helia,heliya',
			'هانا' => 'hana',
			'ثنا' => 'sana',
			'روزبه' => 'roozbeh,rouzbeh',
			'رامتین' => 'ramtin',
			'پارسا' => 'parsa',
			'آریا' => 'aria,arya',
			'آرتین' => 'artin',
			'برنا' => 'borna',
			'سام' => 'sam',
			'کاوه' => 'kaveh,kave',
			'پیام' => 'payam',
			'پیمان' => 'peyman,payman',
			'پژمان' => 'pejman,pezhman',
			'حسام' => 'hesam,hessam',
			'اشکان' => 'ashkan',
			'افشین' => 'afshin',
			'شهریار' => 'shahriar,shahriyar',
			'مهران' => 'mehran',
			'مهرداد' => 'mehrdad',
			'فرید' => 'farid',
			'فردین' => 'fardin',
			'شروین' => 'shervin',
			'رحمان' => 'rahman',
			'رحمت' => 'rahmat',
			'نصرت' => 'nosrat',
			'عزیز' => 'aziz',
			'حبیب' => 'habib',
			'صالح' => 'saleh',
			'رجب' => 'rajab',
			'بابا' => 'baba',
			'آقا' => 'agha,aqa',
			'درویش' => 'darvish',
			'انصار' => 'ansar',
			'جهان' => 'jahan',
			'زمان' => 'zaman',
			'عسگر' => 'asgar,askar',
			'محمود' => 'mahmoud,mahmood,mahmud',
			'توکل' => 'tavakol',
			'توکلی' => 'tavakoli',
			'فراهانی' => 'farahani',
			'رنجبر' => 'ranjbar',
			'مقدم' => 'moghadam,moghaddam,moqadam',
			'شهبازی' => 'shahbazi',
			'زند' => 'zand',
			'ولی' => 'vali',
			'علوی' => 'alavi',
			'رسولی' => 'rasouli,rasooli',
			'لطیفی' => 'latifi',
			'غیاثی' => 'ghiasi',
			'بابایی' => 'babaei,babaee,babaie',
			'آقایی' => 'aghaei,aghaee,aghaie',
			'اسلامی' => 'eslami',
			'نصیری' => 'nasiri',
			'فاضلی' => 'fazeli',
			'صابری' => 'saberi',
			'کرمی' => 'karami',
			'غفاری' => 'ghaffari,ghafari',
			'رضوانی' => 'rezvani',
			'گودرزی' => 'goodarzi,goudarzi',
			'عسگری' => 'asgari,askari'
		];
		$map = [];
		foreach ($groups as $fa => $list) {
			foreach (explode(',', $list) as $en) {
				$map[trim($en)] = $fa;
			}
		}
		return $map;
	}
	private static function suffixes() {
		return [
			'zadeh' => 'زاده',
			'zade' => 'زاده',
			'pour' => 'پور',
			'poor' => 'پور',
			'pur' => 'پور',
			'nejad' => 'نژاد',
			'nezhad' => 'نژاد',
			'nejhad' => 'نژاد',
			'far' => 'فر',
			'nia' => 'نیا',
			'niya' => 'نیا',
			'khah' => 'خواه',
			'vand' => 'وند',
			'lou' => 'لو',
			'loo' => 'لو',
			'ian' => 'یان',
			'yan' => 'یان',
			'ei' => 'ی',
			'ee' => 'ی',
			'ie' => 'ی',
			'i' => 'ی',
			'y' => 'ی'
		];
	}
	private static function prefixes() {
		return [
			'seyed' => 'سید',
			'seyyed' => 'سید',
			'sayed' => 'سید',
			'sayyed' => 'سید',
			'sadat' => 'سادات',
			'haj' => 'حاج',
			'haji' => 'حاجی',
			'mir' => 'میر',
			'abdol' => 'عبد',
			'abdul' => 'عبد',
			'abol' => 'ابو',
			'abo' => 'ابو'
		];
	}
	public static function name_to_fa($name) {
		$name = trim((string) $name);
		if (!preg_match('/[A-Za-z]/', $name)) {
			return $name;
		}
		$out = [];
		foreach (preg_split('/[\s\-_.]+/u', $name) as $w) {
			if ('' === $w) {
				continue;
			}
			$out[] = preg_match('/[A-Za-z]/', $w) ? self::word(strtolower(preg_replace('/[^A-Za-z]/', '', $w))) : $w;
		}
		return implode(' ', array_filter($out, 'strlen'));
	}
	private static function word($w) {
		if ('' === $w) {
			return '';
		}
		$names = self::names();
		if (isset($names[$w])) {
			return $names[$w];
		}
		$pre = self::prefixes();
		if (isset($pre[$w])) {
			return $pre[$w];
		}
		$seg = self::split($w);
		return null !== $seg ? $seg : self::phonetic($w);
	}
	private static function split($w) {
		$names = self::names() + self::prefixes();
		$suf = self::suffixes();
		$n = strlen($w);
		$best = [0 => ['', 0]];
		for ($i = 1; $i <= $n; $i++) {
			for ($j = max(0, $i - 12); $j < $i; $j++) {
				if (!isset($best[$j])) {
					continue;
				}
				$part = substr($w, $j, $i - $j);
				$cand = null;
				if (isset($names[$part])) {
					$cand = ('' === $best[$j][0] ? '' : $best[$j][0] . self::ZWNJ) . $names[$part];
				} elseif ($i === $n && $j > 0 && isset($suf[$part])) {
					$prev = $best[$j][0];
					$fa = $suf[$part];
					if ('ی' === $fa) {
						$cand = $prev . (preg_match('/[اوی]$/u', $prev) ? 'یی' : 'ی');
					} else {
						$cand = $prev . self::ZWNJ . $fa;
					}
				}
				if (null !== $cand && (!isset($best[$i]) || $best[$j][1] + 1 < $best[$i][1])) {
					$best[$i] = [$cand, $best[$j][1] + 1];
				}
			}
		}
		return isset($best[$n]) ? $best[$n][0] : null;
	}
	private static function phonetic($w) {
		$out = '';
		$n = strlen($w);
		$i = 0;
		$two = [
			'kh' => 'خ',
			'sh' => 'ش',
			'ch' => 'چ',
			'gh' => 'ق',
			'zh' => 'ژ',
			'ph' => 'ف',
			'th' => 'ت',
			'ou' => 'و',
			'oo' => 'و',
			'ee' => 'ی',
			'ey' => 'ی',
			'ei' => 'ی',
			'ay' => 'ی',
			'ai' => 'ای',
			'aa' => 'آ'
		];
		$one = [
			'b' => 'ب',
			'p' => 'پ',
			't' => 'ت',
			'j' => 'ج',
			'h' => 'ه',
			'd' => 'د',
			'r' => 'ر',
			'z' => 'ز',
			's' => 'س',
			'f' => 'ف',
			'q' => 'ق',
			'k' => 'ک',
			'g' => 'گ',
			'l' => 'ل',
			'm' => 'م',
			'n' => 'ن',
			'v' => 'و',
			'w' => 'و',
			'y' => 'ی',
			'x' => 'کس',
			'c' => 'ک',
			'u' => 'و',
			'i' => 'ی'
		];
		while ($i < $n) {
			$first = 0 === $i;
			$last2 = $i + 2 === $n;
			$pair = substr($w, $i, 2);
			if ($last2 && 'eh' === $pair) {
				$out .= 'ه';
				$i += 2;
				continue;
			}
			if ($first && 'gh' === $pair) {
				$out .= 'غ';
				$i += 2;
				continue;
			}
			if (isset($two[$pair])) {
				$fa = $two[$pair];
				$out .= $first && in_array($pair, ['ou', 'oo', 'ee', 'ei', 'ey'], true) ? 'ا' . $fa : $fa;
				$i += 2;
				continue;
			}
			$c = $w[$i];
			$last = $i + 1 === $n;
			if ('a' === $c) {
				$out .= $first ? 'ا' : 'ا';
			} elseif ('e' === $c) {
				$out .= $first ? 'ا' : ($last ? 'ه' : '');
			} elseif ('o' === $c) {
				$out .= $first ? 'ا' : ($last ? 'و' : '');
			} elseif ('i' === $c && $first) {
				$out .= 'ای';
			} elseif ('u' === $c && $first) {
				$out .= 'او';
			} else {
				$out .= $one[$c] ?? '';
			}
			$i++;
		}
		return $out;
	}
}
