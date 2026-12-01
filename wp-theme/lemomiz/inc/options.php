<?php
/**
 * Every theme setting with its default value, grouped by Customizer section.
 * Read a value with lmz( 'key' ). Customizer > Lemomiz settings shows one section per group.
 *
 * Field types: text, textarea, html, checkbox, number, url, image, color, select, page, list.
 * "list" is a comma separated list of product IDs or slugs (or category slugs where noted).
 * Multi-line "textarea" fields use one item per line and " | " between the parts of an item.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

define( 'LMZ_UP', 'https://lemomiz.com/wp-content/uploads/' );

/**
 * Settings map: section id => [ title, description, fields ].
 *
 * @return array
 */
function lmz_settings() {
	static $s = null;
	if ( null !== $s ) {
		return $s;
	}
	$up     = LMZ_UP;
	$brands = array( 'bit', 'celever', 'dg', 'doctor', 'gashtavar', 'goldiran', 'hamrah1', 'herba', 'ilia', 'limo', 'mammut', 'max', 'mofid', 'petro', 'rand', 'snapp', 'vda', 'yazd' );
	$logos  = implode( "\n", array_map( function ( $b ) use ( $up ) { return $up . '2025/10/' . $b . '.png'; }, $brands ) );
	$thumbs = $up . 'elementor/thumbs/';

	$s = array(
		'brand'      => array(
			'title'  => 'رنگ‌ها و تایپوگرافی',
			'desc'   => 'رنگ‌های اصلی قالب و اندازه پایه حروف.',
			'fields' => array(
				'color_bg'   => array( 'color', 'رنگ زمینه (کرم)', '#f8f6ef' ),
				'color_cta'  => array( 'color', 'دکمه اصلی (زرد)', '#febd1a' ),
				'color_red'  => array( 'color', 'دکمه قرمز', '#ca2215' ),
				'color_sale' => array( 'color', 'رنگ تخفیف', '#b62519' ),
				'color_sage' => array( 'color', 'رنگ سبز ملایم', '#d5ded3' ),
				'color_ok'   => array( 'color', 'رنگ دکمه‌های فروشگاه (سبز)', '#0a8a4a' ),
				'fs_body'    => array( 'number', 'اندازه متن (px)', 15 ),
				'fs_h1'      => array( 'number', 'اندازه تیتر اصلی H1 (px)', 40 ),
				'fs_h2'      => array( 'number', 'اندازه تیتر بخش‌ها H2 (px)', 28 ),
			),
		),
		'announce'   => array(
			'title'  => 'نوار اطلاعیه بالای سایت',
			'desc'   => 'نوار باریک بالای هدر؛ لینک خالی یعنی صفحه جشنواره.',
			'fields' => array(
				'ann_on'        => array( 'checkbox', 'نمایش نوار اطلاعیه', 1 ),
				'ann_text'      => array( 'text', 'متن', '🎁 جشنواره یلدا:' ),
				'ann_link_text' => array( 'text', 'متن لینک', 'تا ۳۰٪ تخفیف روی همه محصولات ←' ),
				'ann_link'      => array( 'url', 'لینک', '' ),
				'ann_countdown' => array( 'checkbox', 'نمایش شمارش معکوس جشنواره', 1 ),
			),
		),
		'festival'   => array(
			'title'  => 'جشنواره (یلدا)',
			'desc'   => 'نام، زمان پایان، بنر و محتوای صفحه جشنواره. برای صفحه جشنواره، قالب «جشنواره» را روی یک برگه انتخاب کنید.',
			'fields' => array(
				'fest_on'          => array( 'checkbox', 'جشنواره فعال است', 1 ),
				'fest_name'        => array( 'text', 'نام جشنواره', 'جشنواره یلدا' ),
				'fest_ends_text'   => array( 'text', 'متن پایان', 'تا پایان ۳۰ آذر' ),
				'fest_end'         => array( 'text', 'زمان پایان (ISO، به وقت UTC)', '2026-12-21T20:29:59Z' ),
				'fest_page'        => array( 'page', 'برگه جشنواره', 0 ),
				'fest_menu_label'  => array( 'text', 'عنوان در منو', '🎁 جشنواره یلدا' ),
				'fest_banner'      => array( 'image', 'بنر جشنواره (۱۹۵۲ × ۴۳۶)', $up . '2026/12/%D9%87%D8%AF%DB%8C%D9%87-%D8%B4%D8%A8-%DB%8C%D9%84%D8%AF%D8%A7.jpg' ),
				'fest_banner_link' => array( 'url', 'لینک بنر (خالی: هدایای مناسبتی)', '' ),
				'fest_eyebrow'     => array( 'text', 'متن کوچک بالای تیتر', '۳۰ آذر ۱۴۰۵، بلندترین شب سال' ),
				'fest_title'       => array( 'text', 'تیتر صفحه جشنواره', 'جشنواره یلدای لمومیز' ),
				'fest_text'        => array( 'textarea', 'متن زیر تیتر', 'گرم‌ترین هدیه برای بلندترین شب سال؛ تا ۳۰٪ تخفیف، بسته‌بندی یلدایی رایگان و ارسال پیش از یلدا.' ),
				'fest_promo_text'  => array( 'text', 'متن کوتاه تبلیغ (مگامنو)', 'تا ۳۰٪ تخفیف و بسته‌بندی هدیه رایگان' ),
				'fest_perks'       => array( 'textarea', 'مزیت‌ها (آیکن | عنوان | توضیح)', "bag | بسته‌بندی یلدایی رایگان | با روبان قرمز و کارت پیام\nmail | کارت پیام دست‌نویس | متن دلخواهت را در سبد بنویس\ntruck | ارسال پیش از یلدا | برای سفارش‌های تا ۲۷ آذر\nclover | ۴ قسط بدون کارمزد | با ترب‌پی و اسنپ‌پی" ),
				'fest_coupon'      => array( 'text', 'کد تخفیف', 'YALDA1405' ),
				'fest_coupon_h'    => array( 'text', 'تیتر کد تخفیف', 'هرچه بیشتر، گرم‌تر' ),
				'fest_coupon_text' => array( 'text', 'توضیح کد تخفیف', 'روی سبدهای ۳ محصول به بالا، ۵٪ تخفیف اضافه بگیر.' ),
				'fest_steps'       => array( 'textarea', 'پله‌های پیشنهاد (عنوان | توضیح)', "۱ محصول | تخفیف جشنواره روی قیمت\n۲ محصول | + بسته‌بندی هدیه رایگان\n۳ محصول یا بیشتر | + ۵٪ تخفیف اضافه با کد" ),
				'fest_budgets'     => array( 'textarea', 'راهنمای بودجه (عنوان | از | تا، به تومان)', "زیر ۵۰۰ هزار تومان | 0 | 499999\n۵۰۰ هزار تا ۱٫۵ میلیون | 500000 | 1500000\nبالای ۱٫۵ میلیون | 1500001 | 999999999" ),
				'fest_packs'       => array( 'textarea', 'پک‌های هدیه (محصول | توضیح | روبان)', "desk-organizer-special-pack | کامل‌ترین هدیه برای یک میز کار گرم | هدیه ویژه یلدا\ndesk-organizer-medium-pack | دسک پد، ماوس پد و زیرلیوانی | \ndesk-organizer-small-pack | شروعی دلنشین برای یک میز مرتب | " ),
				'fest_hafez'       => array( 'checkbox', 'نمایش فال حافظ', 1 ),
				'fest_wrap_img'    => array( 'image', 'تصویر بسته‌بندی', $up . '2024/01/elt-desk-pad-light-mediumplus-gal6-min.png' ),
				'fest_wrap_title'  => array( 'text', 'تیتر بسته‌بندی', 'هدیه‌ات را ما می‌پیچیم' ),
				'fest_wrap_text'   => array( 'textarea', 'متن بسته‌بندی', 'هر سفارش جشنواره در جعبه کرافت با روبان قرمز، شاخه خشک و کارت پیام دست‌نویس بسته‌بندی می‌شود؛ آماده برای گذاشتن کنار انار و هندوانه. کافی است متن پیامت را در توضیحات سفارش بنویسی تا با خط خوش روی کارت نوشته شود.' ),
				'fest_corp_title'  => array( 'text', 'تیتر بخش سازمانی', 'هدیه یلدای سازمانی' ),
				'fest_corp_text'   => array( 'textarea', 'متن بخش سازمانی', 'برای همکاران و مشتریانت هدیه‌ای کاربردی و ماندگار بفرست؛ قیمت ویژه بالای ۵۰ عدد، چاپ لوگو و ارسال به همه شهرها.' ),
				'fest_faq'         => array( 'textarea', 'سوالات متداول جشنواره (سوال | پاسخ)', "جشنواره یلدای لمومیز تا کی ادامه دارد؟ | جشنواره تا پایان روز ۳۰ آذر ۱۴۰۵ (شب یلدا) ادامه دارد و تخفیف‌ها روی قیمت محصولات اعمال شده‌اند.\nاگر سفارش بدهم، پیش از شب یلدا می‌رسد؟ | سفارش‌هایی که تا ۲۷ آذر ثبت شوند، برای تهران و مراکز استان پیش از شب یلدا ارسال می‌شوند.\nبسته‌بندی هدیه یلدایی هزینه دارد؟ | نه؛ در دوره جشنواره، بسته‌بندی هدیه یلدایی و کارت پیام برای همه سفارش‌ها رایگان است.\nکد تخفیف یلدا با تخفیف محصولات جمع می‌شود؟ | کد YALDA1405 روی سبدهای ۳ محصول به بالا، ۵٪ تخفیف اضافه می‌دهد.\nبرای هدیه یلدای سازمانی چه کنم؟ | برای سفارش‌های بالای ۵۰ عدد از صفحه هدایای سازمانی درخواست ثبت کنید تا با قیمت ویژه و بسته‌بندی برند شما آماده شود." ),
			),
		),
		'header'     => array(
			'title'  => 'هدر و مگامنو',
			'desc'   => 'اگر در «نمایش > فهرست‌ها» منویی برای «منوی اصلی» تعیین کنید، همان نمایش داده می‌شود؛ به آیتمی که کلاس CSS آن lmz-mega است، مگامنو اضافه می‌شود.',
			'fields' => array(
				'hdr_sticky'      => array( 'checkbox', 'هدر چسبان', 1 ),
				'mega_cats'       => array( 'list', 'دسته‌بندی‌های مگامنو (نامک دسته‌ها)', 'desk-pads,mousepads,coaster,organizers,notepad,paper-stands,monitor-stand,ergonomics,special-pack,bag' ),
				'mega_cats_title' => array( 'text', 'عنوان ستون دسته‌ها', 'دسته‌بندی‌ها' ),
				'mega_products'   => array( 'list', 'محصولات منتخب مگامنو', 'deskpad-f-d-l,desk-organizer-medium-pack,notepad-slim-black' ),
				'mega_prod_title' => array( 'text', 'عنوان ستون محصولات', 'محبوب‌ترین‌ها' ),
				'mega_promo_on'   => array( 'checkbox', 'نمایش کاشی تبلیغ', 1 ),
				'mega_promo_img'  => array( 'image', 'تصویر کاشی تبلیغ (خالی: بنر جشنواره)', '' ),
				'mega_promo_link' => array( 'url', 'لینک کاشی تبلیغ (خالی: صفحه جشنواره)', '' ),
				'mega_foot'       => array( 'textarea', 'لینک‌های پایین مگامنو (عنوان | لینک)', "همه محصولات ← | /shop/\nپرفروش‌ترین‌ها | /shop/?orderby=popularity\nهدایای سازمانی | /bulk-purchase/\nراهنمای انتخاب | /contact_us/#faq" ),
				'nav_fallback'    => array( 'textarea', 'منوی پیش‌فرض (عنوان | لینک)، وقتی منویی تعیین نشده', "محصولات | mega\nپدهای رومیزی | cat:desk-pads\nنظم‌دهنده‌ها | cat:organizers\nهدایای سازمانی | gifts\nمجله | blog" ),
			),
		),
		'gifts'      => array(
			'title'  => 'هدایای سازمانی',
			'desc'   => 'زیرمنوی هدایای سازمانی و بخش‌های برگه با قالب «هدایای سازمانی».',
			'fields' => array(
				'gifts_menu_on'  => array( 'checkbox', 'نمایش زیرمنو', 1 ),
				'gifts_label'    => array( 'text', 'عنوان منو', 'هدایای سازمانی' ),
				'gifts_page'     => array( 'page', 'برگه هدایای سازمانی', 0 ),
				'gift1_title'    => array( 'text', 'برنامه ۱: عنوان', 'پک خوش‌آمدگویی' ),
				'gift1_sub'      => array( 'text', 'برنامه ۱: توضیح منو', 'نخستین روز همکار تازه، به یاد ماندنی' ),
				'gift1_text'     => array( 'textarea', 'برنامه ۱: متن', 'نخستین روز کاری، آغاز یک همراهی است. میزی آراسته با دسک پد، زیرلیوانی و نوت پد لمومیز، به همکار تازه می‌گوید که از همین امروز جزئی از تیمی است که به جزئیات اهمیت می‌دهد.' ),
				'gift1_products' => array( 'list', 'برنامه ۱: محصولات', 'desk-organizer-small-pack,desk-organizer-medium-pack,notepad-slim-black' ),
				'gift2_title'    => array( 'text', 'برنامه ۲: عنوان', 'هدایای مناسبتی' ),
				'gift2_sub'      => array( 'text', 'برنامه ۲: توضیح منو', 'یلدا، نوروز، روز کارمند و سالگرد سازمان' ),
				'gift2_text'     => array( 'textarea', 'برنامه ۲: متن', 'یلدا، نوروز، روز کارمند یا سالگرد سازمان؛ هدیه‌ای که هر روز روی میز دیده می‌شود، قدردانی را ماندگار می‌کند. بسته‌بندی ویژه هر مناسبت و کارت پیام اختصاصی.' ),
				'gift2_products' => array( 'list', 'برنامه ۲: محصولات', 'desk-organizer-special-pack,deskpad-f-d-l,coasters-f-d-4' ),
				'gift3_title'    => array( 'text', 'برنامه ۳: عنوان', 'هدیه ماندگار برای مشتریان' ),
				'gift3_sub'      => array( 'text', 'برنامه ۳: توضیح منو', 'یادگاری از برند شما روی میز مشتریانتان' ),
				'gift3_text'     => array( 'textarea', 'برنامه ۳: متن', 'یادگاری از برند شما بر میز مشتریانتان؛ محصولی ممتاز با لوگو یا پیام اختصاصی که هر روز، کیفیت همکاری با شما را یادآوری می‌کند.' ),
				'gift3_products' => array( 'list', 'برنامه ۳: محصولات', 'notepad-slim-gold,mouspad-f-d-l,felt-cable-organizers' ),
				'gifts_hero_img' => array( 'image', 'تصویر سربرگ', $up . '2024/01/elt-desk-pad-light-mediumplus-gal7-min.png' ),
				'gifts_badge'    => array( 'text', 'برچسب سربرگ', 'بالای ۵۰ عدد' ),
				'gifts_title'    => array( 'text', 'تیتر برگه', 'هدایای سازمانی و خرید عمده لمومیز' ),
				'gifts_text'     => array( 'textarea', 'متن سربرگ', 'هدیه‌ای ماندگار و درخور برای همکاران، مشتریان و تیم شما؛ با قیمت ویژه و امکان شخصی‌سازی.' ),
				'gifts_steps'    => array( 'textarea', 'مراحل سفارش (عنوان | توضیح)', "ثبت درخواست | تعداد، محصولات و زمان تحویل را در فرم بنویسید.\nمشاوره و پیش‌فاکتور | کارشناس ما برای انتخاب بهترین ترکیب با شما تماس می‌گیرد.\nشخصی‌سازی | بسته‌بندی، کارت پیام یا لوگوی برند شما.\nتولید و ارسال | بسته‌بندی با حوصله و ارسال به هر نقطه از ایران." ),
				'gifts_form'     => array( 'text', 'شورت‌کد فرم (اختیاری، مثلا Contact Form 7)', '' ),
				'gifts_email'    => array( 'text', 'ایمیل دریافت درخواست‌ها (خالی: ایمیل مدیر)', '' ),
				'gifts_faq'      => array( 'textarea', 'سوالات خرید سازمانی (سوال | پاسخ)', "خرید اقساطی چطور انجام می‌شود؟ | در مرحله پرداخت، ترب‌پی یا اسنپ‌پی را انتخاب کنید تا مبلغ سفارش در ۴ قسط و بدون کارمزد پرداخت شود.\nبرای خرید سازمانی و عمده باید چه کار کنم؟ | برای سفارش‌های بالای ۵۰ عدد، از همین صفحه درخواست ثبت کنید یا با پشتیبانی در تلگرام در ارتباط باشید.\nامکان چاپ لوگو روی محصولات هست؟ | برای سفارش‌های سازمانی، امکان شخصی‌سازی بسته‌بندی و حک یا چاپ لوگو روی برخی محصولات وجود دارد." ),
			),
		),
		'home'       => array(
			'title'  => 'صفحه اصلی',
			'desc'   => 'بخش‌های صفحه اصلی به ترتیب نمایش. هر بخش را می‌توانید خاموش کنید.',
			'fields' => array(
				'home_hero_img'    => array( 'image', 'سربرگ: تصویر', $up . '2024/01/elt-desk-pad-light-mediumplus-gal3-min.png' ),
				'home_hero_pill'   => array( 'text', 'سربرگ: برچسب (خالی: نام جشنواره)', '' ),
				'home_hero_title'  => array( 'text', 'سربرگ: تیتر', 'اکسسوری لوکس میز کار' ),
				'home_hero_text'   => array( 'text', 'سربرگ: متن', 'برای کسانی که کارشان را جدی می‌گیرند.' ),
				'home_hero_btn'    => array( 'text', 'سربرگ: دکمه', 'خرید از جشنواره ←' ),
				'home_hero_url'    => array( 'url', 'سربرگ: لینک دکمه (خالی: جشنواره)', '' ),
				'home_logos_on'    => array( 'checkbox', 'نمایش لوگوی برندها', 1 ),
				'home_logos_label' => array( 'text', 'متن کنار لوگوها', 'انتخاب برندهای پیشرو:' ),
				'home_logos'       => array( 'textarea', 'لوگوها (یک نشانی تصویر در هر خط)', $logos ),
				'home_packs_on'    => array( 'checkbox', 'نمایش پک‌های هدیه', 1 ),
				'home_packs_title' => array( 'text', 'پک‌ها: تیتر', 'هدیه‌ای درخور میز کار' ),
				'home_packs_sub'   => array( 'text', 'پک‌ها: زیرتیتر', 'سه پک کامل، طراحی‌شده برای آغاز سطحی تازه از کار.' ),
				'home_packs'       => array( 'textarea', 'پک‌ها (محصول | نام | توضیح | روبان)', "desk-organizer-small-pack | پک آغاز | نخستین قدم برای میزی منظم و آرام | \ndesk-organizer-medium-pack | پک حرفه‌ای | دسک پد، ماوس پد و زیرلیوانی در هماهنگی کامل | انتخاب حرفه‌ای‌ها\ndesk-organizer-special-pack | پک ویژه | کامل‌ترین مجموعه، برای میزی که امضای شماست | " ),
				'home_tiers_on'    => array( 'checkbox', 'نمایش بخش خرید چندتایی', 1 ),
				'home_cats_on'     => array( 'checkbox', 'نمایش دسته‌بندی‌ها', 1 ),
				'home_cats_title'  => array( 'text', 'دسته‌ها: تیتر', 'خرید بر اساس دسته‌بندی' ),
				'home_cats'        => array( 'list', 'دسته‌ها (نامک، ۷ مورد)', 'desk-pads,monitor-stand,notepad,paper-stands,ergonomics,coaster,organizers' ),
				'home_best_on'     => array( 'checkbox', 'نمایش پرفروش‌ترین‌ها', 1 ),
				'home_best_title'  => array( 'text', 'پرفروش‌ها: تیتر', 'پرفروش‌ترین‌ها' ),
				'home_best_sub'    => array( 'text', 'پرفروش‌ها: زیرتیتر', 'محبوب‌ترین ابزارهای لمومیز؛ با دقت طراحی‌شده، با زیبایی ساخته‌شده.' ),
				'home_best'        => array( 'list', 'پرفروش‌ها: محصولات (خالی: پرفروش‌ترین‌های واقعی)', 'desk-organizer-special-pack,deskpad-f-d-l,desk-organizer-medium-pack,mouspad-f-d-l,notepad-slim-black,deskpad-f-d-xl,coasters-f-d-4,felt-cable-organizers,wrist-rest-right-hand-d,analog-paper-daily,deskpad-f-d-sm,notepad-slim-gold,analog-travel-case,deskpad-f-d-s,monitor-stand,notepad-refills-pack-slim,coasters-f-l-4,deskpad-f-l-29-65' ),
				'home_best_count'  => array( 'number', 'پرفروش‌ها: تعداد', 16 ),
				'home_best_badge'  => array( 'number', 'پرفروش‌ها: تعداد برچسب «پرفروش»', 6 ),
				'home_banner_on'   => array( 'checkbox', 'نمایش بنر میانی', 1 ),
				'home_banner_img'  => array( 'image', 'بنر میانی: تصویر', $up . '2024/04/Grovemade-Refillable-Metal-Notepad-02-1200x901-1.jpg' ),
				'home_banner_h'    => array( 'text', 'بنر میانی: تیتر', 'نوت پد فلزی لمومیز' ),
				'home_banner_text' => array( 'text', 'بنر میانی: متن', 'سنگین، دقیق و ماندگار؛ برای ایده‌هایی که ارزش ماندن دارند.' ),
				'home_banner_btn'  => array( 'text', 'بنر میانی: دکمه', 'مشاهده نوت پدها ←' ),
				'home_banner_url'  => array( 'text', 'بنر میانی: لینک', 'cat:notepad' ),
				'home_quotes_on'   => array( 'checkbox', 'نمایش نظرات مشتریان', 1 ),
				'home_quotes_h'    => array( 'text', 'نظرات: تیتر', 'محبوب حرفه‌ای‌ها' ),
				'home_quotes_sub'  => array( 'text', 'نظرات: زیرتیتر', 'آنچه مشتریان درباره لمومیز می‌گویند' ),
				'home_quotes'      => array( 'textarea', 'نظرات (تصویر | متن | نام | سمت)', $thumbs . "lemo-P10-01-min-q09a57johfjdcrlxax2iufal4i9ist6o4oic5p09kg.png | میز کارم حالا همان‌قدر آرام است که می‌خواستم؛ هر جزئیاتش پیداست که با وسواس ساخته شده. | سارا م. | معمار\n" . $thumbs . "lemo-P02-qmz9gv1csxipazwmjjyxlyl2gaantl7a6lhkcmr628.jpg | نوت پد فلزی، مهم‌ترین ابزار صبح‌های من شده؛ سنگین، دقیق و واقعا لوکس. | رضا ن. | مدیر محصول\n" . $thumbs . "lemo-P01-01-min-q09a2ljthzyp3regjsftx30hpz4tf2tifr9s60vmuo.png | از وقتی دسک‌پد لمومیز رو گذاشتم، میز کارم آروم‌تر و مرتب‌تر شده و دیگه دلم نمیاد شلوغش کنم. | مریم ک. | طراح محصول\n" . $thumbs . "lemo-P04-01-min-q09a3xhl6jsbjvgtrv5sy8x00mkjbn3tmcjjn4wk1c.png | برای تیم ۸ نفره‌مون هدیه گرفتیم. کیفیت دوخت و بسته‌بندی واقعا حرفه‌ای بود. | امیرحسین ت. | مدیر استودیو\n" . $thumbs . "lemo-P07-01-min-q09a4lxe48prxqhbt5q3r2qzgn82vrsudpi64bwbjk.png | لیست کارهای آنالوگ کمکم کرد صبح‌ها با تمرکز شروع کنم و گوشی رو کنار بذارم. | علی ر. | برنامه‌نویس\n" . $thumbs . "lemo-P11-01-min-q09a5raagyae4kt93nlossb9llk8agd17e7j8i6zxs.png | بافت نمد توی عکاسی محصول فوق‌العاده‌ست. چند ماهه هر روز ازش استفاده می‌کنم. | نگار ف. | عکاس" ),
				'home_story_on'    => array( 'checkbox', 'نمایش نوار داستان', 1 ),
				'home_story_img'   => array( 'image', 'داستان: تصویر', $up . '2024/01/elt-desk-pad-light-mediumplus-gal1-min.png' ),
				'home_story_h'     => array( 'text', 'داستان: تیتر', 'استودیو طراحی محصول لمومیز' ),
				'home_story_text'  => array( 'textarea', 'داستان: متن', 'هر قطعه حاصل ساعت‌ها طراحی، نمونه‌سازی و بازنگری است؛ تا ابزاری بسازیم که سطح کار شما را بالاتر ببرد.' ),
				'home_new_on'      => array( 'checkbox', 'نمایش تازه‌ها', 1 ),
				'home_new_title'   => array( 'text', 'تازه‌ها: تیتر', 'تازه‌های لمومیز' ),
				'home_new_sub'     => array( 'text', 'تازه‌ها: زیرتیتر', 'جدیدترین ساخته‌های استودیو' ),
				'home_new_count'   => array( 'number', 'تازه‌ها: تعداد', 10 ),
				'home_note_on'     => array( 'checkbox', 'نمایش یادداشت بنیان‌گذار', 1 ),
				'home_note_img'    => array( 'image', 'یادداشت: تصویر', $up . '2025/12/header-big-5-min.png' ),
				'home_note_eyebrow' => array( 'text', 'یادداشت: متن کوچک', 'یادداشتی از استودیو لمومیز' ),
				'home_note_h'      => array( 'text', 'یادداشت: تیتر', 'از ۱۳۹۹، وسواس بر جزئیات' ),
				'home_note_text'   => array( 'textarea', 'یادداشت: متن (پاراگراف‌ها با یک خط خالی)', "لمومیز از یک جست‌وجوی ساده آغاز شد: دسک‌پدی هم‌سطح ایده‌هایی که روی آن شکل می‌گیرند. وقتی چنین چیزی را نیافتیم، تصمیم گرفتیم خودمان طراحی‌اش کنیم.\n\nامروز همان دقت را در هر محصول تکرار می‌کنیم؛ از انتخاب نمد و فلز تا آخرین دوخت. باور داریم ابزار درست، کیفیت کار و آرامش ذهن را دگرگون می‌کند." ),
				'home_note_sign'   => array( 'text', 'یادداشت: امضا', 'تیم طراحی لمومیز' ),
				'home_note_role'   => array( 'text', 'یادداشت: زیر امضا', 'استودیو طراحی محصول' ),
				'home_note_btn'    => array( 'text', 'یادداشت: دکمه', 'داستان کامل ما ←' ),
				'home_note_url'    => array( 'text', 'یادداشت: لینک', 'page:about-us' ),
				'home_stats_on'    => array( 'checkbox', 'نمایش ویژگی‌ها', 1 ),
				'home_stats'       => array( 'textarea', 'ویژگی‌ها (آیکن | عنوان | متن)', "pin | طراحی و ساخت ایران | هر قطعه را استادکارانی ایرانی، با استانداردی جهانی می‌سازند.\nshield | انتخاب ۱۸ برند پیشرو | برای هدایای سازمانی و تجهیز تیم‌هایی که کیفیت برایشان مهم است.\ntruck | تحویل در سراسر ایران | بسته‌بندی ممتاز و ارسالی مطمئن تا میز کار شما." ),
			),
		),
		'tiers'      => array(
			'title'  => 'تخفیف خرید چندتایی',
			'desc'   => 'تخفیف پلکانی بر اساس تعداد هر محصول در سبد. همین پله‌ها در کارت‌های تعداد صفحه محصول و بخش «یکدست، برای تمام تیم» صفحه اصلی نمایش داده می‌شوند.',
			'fields' => array(
				'tiers_on'       => array( 'checkbox', 'اعمال تخفیف در سبد خرید', 1 ),
				'tiers'          => array( 'text', 'پله‌ها (تعداد:درصد، با ویرگول)', '2:15,4:36,6:48,10:53' ),
				'tiers_cats'     => array( 'list', 'دسته‌های مشمول (نامک؛ خالی: همه محصولات)', 'desk-pads,mousepads,coaster' ),
				'tiers_cards'    => array( 'text', 'کارت‌های تعداد در صفحه محصول', '1,2,4,10' ),
				'tiers_badge'    => array( 'text', 'برچسب بخش صفحه اصلی', 'تا ۵۳٪ تخفیف خرید چندتایی' ),
				'tiers_title'    => array( 'text', 'تیتر بخش صفحه اصلی', 'یکدست، برای تمام تیم' ),
				'tiers_sub'      => array( 'text', 'زیرتیتر', 'هرچه تعداد بیشتر، صرفه بیشتر. تعداد را انتخاب کنید تا قیمت‌های این هفته را ببینید.' ),
				'tiers_products' => array( 'list', 'محصولات بخش صفحه اصلی', 'deskpad-f-d-s,deskpad-f-d-sm,deskpad-f-d-l,mouspad-f-d-l,coaster-f-d-1' ),
				'tiers_bundle'   => array( 'text', 'کارت ثابت اول (محصول)', 'desk-organizer-special-pack' ),
				'tiers_note'     => array( 'text', 'یادداشت زیر بخش', '' ),
			),
		),
		'shipping'   => array(
			'title'  => 'ارسال رایگان',
			'desc'   => 'آستانه ارسال رایگان و نوار پیشرفت در سبد کناری، سبد خرید و صفحه پرداخت.',
			'fields' => array(
				'classic_cart'     => array( 'checkbox', 'سبد خرید و پرداخت کلاسیک (لازم برای نوار ارسال رایگان، هدیه صفحه پرداخت و پیام‌های فارسی)', 1 ),
				'ship_threshold'   => array( 'number', 'آستانه ارسال رایگان (تومان)', 5000000 ),
				'ship_auto_free'   => array( 'checkbox', 'بالای آستانه، هزینه همه روش‌های ارسال صفر شود', 1 ),
				'ship_bar_mini'    => array( 'checkbox', 'نوار در سبد کناری', 1 ),
				'ship_bar_cart'    => array( 'checkbox', 'نوار در صفحه سبد خرید', 1 ),
				'ship_bar_checkout' => array( 'checkbox', 'نوار در صفحه پرداخت', 1 ),
				'ship_bar_text'    => array( 'text', 'متن نوار ({amount} = مبلغ باقی‌مانده)', '{amount} تا ارسال رایگان' ),
				'ship_bar_done'    => array( 'text', 'متن پس از رسیدن به آستانه', 'ارسال سفارش شما رایگان شد' ),
				'ship_free_label'  => array( 'text', 'برچسب روش ارسال رایگان', 'ارسال رایگان' ),
			),
		),
		'gift_offer' => array(
			'title'  => 'هدیه صفحه پرداخت',
			'desc'   => 'اگر مشتری یکی از محصولات انتخابی شما را به سفارش اضافه کند، تخفیف درصدی، مبلغی یا ارسال رایگان می‌گیرد.',
			'fields' => array(
				'go_on'       => array( 'checkbox', 'فعال', 1 ),
				'go_products' => array( 'list', 'محصولات هدیه (شناسه یا نامک)', '3161,3162' ),
				'go_type'     => array(
					'select',
					'نوع امتیاز',
					'shipping_amount',
					array(
						'shipping_amount' => 'تخفیف مبلغی روی هزینه ارسال',
						'shipping_free'   => 'ارسال رایگان',
						'product_percent' => 'تخفیف درصدی روی محصول هدیه',
						'product_amount'  => 'تخفیف مبلغی روی محصول هدیه',
					),
				),
				'go_value'    => array( 'number', 'مقدار (تومان یا درصد)', 100000 ),
				'go_min'      => array( 'number', 'حداقل مبلغ سبد برای نمایش (تومان)', 0 ),
				'go_title'    => array( 'text', 'تیتر', 'تبریک 🎁 ۱۰۰ هزار تومان تخفیف هزینه ارسال در انتظار شماست!' ),
				'go_text'     => array( 'text', 'متن', 'یکی از دو رنگ زیر را به سفارش خود اضافه کنید تا تخفیف ارسال اعمال شود:' ),
				'go_done'     => array( 'text', 'متن پس از انتخاب', 'هدیه شما به سفارش اضافه شد و تخفیف اعمال شد.' ),
				'go_label'    => array( 'text', 'عنوان ردیف تخفیف در سفارش', 'تخفیف هدیه انتخابی' ),
			),
		),
		'product'    => array(
			'title'  => 'صفحه محصول',
			'desc'   => 'انتخابگر رنگ، سایز و تعداد، خطوط اعتماد، قسط، پیشنهاد ویژه و بخش‌های زیر محصول.',
			'fields' => array(
				'pdp_pickers'    => array( 'checkbox', 'کارت‌های رنگ و سایز برای خانواده محصولات (دسک پد، ماوس پد، زیرلیوانی، نوت پد)', 1 ),
				'pdp_qty_cards'  => array( 'checkbox', 'کارت‌های تعداد با قیمت خرید چندتایی', 1 ),
				'pdp_sale_line'  => array( 'checkbox', 'نمایش نام جشنواره بالای قیمت تخفیف‌دار', 1 ),
				'pdp_inst_on'    => array( 'checkbox', 'نمایش خط خرید قسطی', 1 ),
				'pdp_inst_parts' => array( 'number', 'تعداد قسط', 4 ),
				'pdp_inst_text'  => array( 'text', 'متن قسط ({amount} = مبلغ هر قسط)', 'یا ۴ قسط {amount} با ترب‌پی یا اسنپ‌پی، بدون کارمزد' ),
				'pdp_inst_logo'  => array( 'image', 'لوگوی کنار قسط', 'https://lemomiz.com/wp-content/plugins/snapppay-woocommerce-gateway/assets/images/logo-bg.png' ),
				'pdp_trust'      => array( 'textarea', 'خطوط اعتماد (آیکن | متن)', "truck | ارسال رایگان سفارش‌های بالای ۵ میلیون\npin | طراحی و ساخت ایران\nshield | ضمانت کیفیت ساخت" ),
				'pdp_video'      => array( 'url', 'ویدیوی پیش‌فرض گالری (فیلد سفارشی lmz_video هر محصول جایگزین آن می‌شود)', '' ),
				'pdp_why'        => array( 'textarea', 'متن «چرا دوستش خواهید داشت» وقتی توضیح کوتاه خالی است', 'محصولی ساده و ماندگار، از متریال طبیعی و ممتاز؛ برای میز کاری که سطح کار شما را بالاتر می‌برد.' ),
				'pdp_ship'       => array( 'textarea', 'ارسال و مرجوعی (یک مورد در هر خط)', "ارسال به سراسر ایران با پست پیشتاز و تیپاکس\nآماده‌سازی و ارسال سفارش‌ها ۱ تا ۳ روز کاری\n۷ روز ضمانت بازگشت کالا در صورت مغایرت یا آسیب‌دیدگی" ),
				'pdp_addons_h'   => array( 'text', 'تیتر تکمیل‌کننده‌ها', 'تکمیل‌کننده‌های میز شما' ),
				'pdp_addons'     => array( 'list', 'تکمیل‌کننده‌ها (خالی: فروش متقابل محصول)', 'coasters-f-d-4,felt-cable-organizers,mouspad-f-d-l,wrist-rest-right-hand-d,analog-paper-daily,coaster-f-l-1,notepad-refills-pack-slim' ),
				'pdp_setups_h'   => array( 'text', 'تیتر مجموعه‌ها', 'مجموعه‌های کامل لمومیز' ),
				'pdp_setups'     => array( 'list', 'مجموعه‌ها (خالی: محصولات پیشنهادی)', 'desk-organizer-small-pack,desk-organizer-medium-pack,desk-organizer-special-pack,monitor-stand,notepad-stand,metal-box-package' ),
				'pdp_principles' => array( 'textarea', 'اصول لمومیز (تصویر | عنوان | متن)', $up . "2025/12/header-big-5-min.png | کیفیت در سادگی | کیفیت در سادگی، پیش‌شرط کیفیت در پیچیدگی است. کمتر می‌سازیم، اما بهتر.\n" . $up . "2024/01/elt-desk-pad-light-mediumplus-gal4-min.png | ساخته‌شده برای ماندن | متریالی را برمی‌گزینیم که سال‌ها بماند و تا آخرین روز، همان حس روز نخست را داشته باشد.\n" . $up . '2022/07/1401-05-09-00.36.57.jpg | جزئیات، یعنی احترام | ساعت‌ها صرف کوچک‌ترین جزئیات می‌کنیم، تا شما تنها به کارتان بیندیشید.' ),
				'pdp_offer_on'   => array( 'checkbox', 'پنجره پیشنهاد ویژه', 1 ),
				'pdp_offer_h'    => array( 'text', 'پیشنهاد: تیتر', '۱۰٪ تخفیف نخستین خرید' ),
				'pdp_offer_text' => array( 'text', 'پیشنهاد: متن', 'شماره موبایل خود را وارد کنید تا کد تخفیف و دعوت‌نامه جشنواره‌ها برایتان ارسال شود.' ),
				'pdp_offer_img'  => array( 'image', 'پیشنهاد: تصویر', $up . '2024/01/elt-desk-pad-light-mediumplus-gal2-min.png' ),
				'pdp_offer_wait' => array( 'number', 'پیشنهاد: نمایش پس از (ثانیه)', 15 ),
			),
		),
		'contact'    => array(
			'title'  => 'راه‌های ارتباطی و پیگیری سفارش',
			'desc'   => 'این اطلاعات در صفحه پیگیری سفارش، تماس با ما و فوتر نمایش داده می‌شود.',
			'fields' => array(
				'ch_title'       => array( 'text', 'تیتر کارت‌ها', 'راه‌های ارتباط با پشتیبانی' ),
				'ch_sub'         => array( 'text', 'زیرتیتر', 'اگر پاسخ خود را نیافتید، از هر راهی که راحت‌ترید با ما در ارتباط باشید.' ),
				'ch_on_tracking' => array( 'checkbox', 'نمایش در صفحه پیگیری سفارش', 1 ),
				'ch_telegram'    => array( 'text', 'تلگرام پشتیبانی (نام کاربری)', 'lemomizadmin' ),
				'ch_instagram'   => array( 'text', 'اینستاگرام (نام کاربری)', 'lemomiz' ),
				'ch_phone'       => array( 'text', 'تلفن (نمایشی)', '۰۹۳۷۳۲۹۳۳۹۳' ),
				'ch_phone_raw'   => array( 'text', 'تلفن (برای لینک tel)', '+989373293393' ),
				'ch_email'       => array( 'text', 'ایمیل پشتیبانی', 'support@lemomiz.com' ),
				'ch_email2'      => array( 'text', 'ایمیل مدیریت و همکاری', 'info@lemomiz.com' ),
				'ch_channel'     => array( 'text', 'کانال تلگرام (نام کاربری)', 'lemomiz' ),
				'ch_hours'       => array( 'text', 'ساعت کاری', 'شنبه تا پنجشنبه، ۱۰ تا ۱۷' ),
				'ch_address'     => array( 'text', 'نشانی', 'ایران، مشهد، بلوار مجد، مجتمع مجد ۲-S1 (ضامن آهو)، طبقه ۱ واحد ۱۱۴' ),
				'soc_instagram'  => array( 'url', 'اینستاگرام', 'https://www.instagram.com/lemomiz' ),
				'soc_linkedin'   => array( 'url', 'لینکدین', 'https://www.linkedin.com/company/lemomiz' ),
				'soc_pinterest'  => array( 'url', 'پینترست', 'https://www.pinterest.com/lemomiz/' ),
				'soc_spotify'    => array( 'url', 'اسپاتیفای', 'https://open.spotify.com/user/31n7cbl3ij6ua4pbn2itucrmx7vu' ),
				'soc_telegram'   => array( 'url', 'تلگرام', 'https://t.me/lemomiz' ),
				'soc_youtube'    => array( 'url', 'یوتیوب', 'https://www.youtube.com/channel/UCH_R_ZA64K_cmPyM9BBItQg' ),
				'contact_faq'    => array( 'textarea', 'سوالات متداول صفحه تماس (سوال | پاسخ)', "سفارش من چند روزه ارسال می‌شود؟ | سفارش‌ها معمولا ظرف ۱ تا ۳ روز کاری آماده و ارسال می‌شوند. کد رهگیری از طریق پیامک برای شما فرستاده می‌شود.\nامکان مرجوع کردن کالا وجود دارد؟ | در صورت آسیب‌دیدگی یا مغایرت، تا ۷ روز پس از دریافت می‌توانید درخواست مرجوعی ثبت کنید. جزئیات در صفحه قوانین آمده است.\nخرید اقساطی چطور انجام می‌شود؟ | در مرحله پرداخت، ترب‌پی یا اسنپ‌پی را انتخاب کنید تا مبلغ سفارش در ۴ قسط و بدون کارمزد پرداخت شود.\nبرای خرید سازمانی و عمده باید چه کار کنم؟ | برای سفارش‌های بالای ۵۰ عدد، از صفحه هدایای سازمانی درخواست ثبت کنید یا با پشتیبانی در تلگرام در ارتباط باشید.\nدسک پد نمدی را چطور تمیز کنم؟ | برای تمیز کردن روزانه، جاروی شارژی یا غلتک پرزگیر کافی است. از شستشو با آب داغ خودداری کنید." ),
			),
		),
		'account'    => array(
			'title'  => 'حساب کاربری',
			'desc'   => 'پیشخوان کارتی، پنجره جزئیات سفارش و کد رهگیری.',
			'fields' => array(
				'acc_cards'      => array( 'checkbox', 'پیشخوان به صورت کارت‌های جدا', 1 ),
				'acc_modal'      => array( 'checkbox', 'جزئیات سفارش در پنجره (پاپ‌آپ)', 1 ),
				'acc_recent'     => array( 'number', 'تعداد سفارش‌های اخیر در پیشخوان', 4 ),
				'acc_track_meta' => array( 'text', 'فیلد سفارشی کد رهگیری پست (meta key)', '_lmz_tracking_code' ),
				'acc_hello'      => array( 'text', 'متن خوش‌آمد پیشخوان', 'سفارش‌های اخیر، آدرس‌ها و اطلاعات حساب خود را از اینجا مدیریت کنید.' ),
			),
		),
		'footer'     => array(
			'title'  => 'فوتر و خبرنامه',
			'desc'   => 'ستون‌های لینک از فهرست‌های «فوتر» خوانده می‌شوند؛ اگر تعیین نشده باشند، لینک‌های پیش‌فرض نمایش داده می‌شوند.',
			'fields' => array(
				'news_on'          => array( 'checkbox', 'نمایش خبرنامه', 1 ),
				'news_title'       => array( 'text', 'خبرنامه: تیتر', 'خبرنامه لمومیز' ),
				'news_text'        => array( 'text', 'خبرنامه: متن', 'دسترسی زودهنگام به محصولات تازه و یادداشت ماهانه «پنج چیزی که این ماه دوستشان داشتیم»' ),
				'news_text2'       => array( 'text', 'خبرنامه: متن دوم', 'با ثبت ایمیل یا شماره موبایل، به جمع مشترکان بپیوندید:' ),
				'news_placeholder' => array( 'text', 'خبرنامه: متن داخل کادر', 'ایمیل یا شماره موبایل' ),
				'news_btn'         => array( 'text', 'خبرنامه: دکمه', 'عضویت ←' ),
				'news_action'      => array( 'url', 'خبرنامه: نشانی ارسال فرم (خالی: ایمیل به مدیر سایت)', '' ),
				'ft_col1'          => array( 'text', 'عنوان ستون ۱', 'فروشگاه' ),
				'ft_col2'          => array( 'text', 'عنوان ستون ۲', 'خدمات مشتریان' ),
				'ft_col3'          => array( 'text', 'عنوان ستون ۳', 'لمومیز' ),
				'ft_col4'          => array( 'text', 'عنوان ستون تماس', 'ارتباط با ما' ),
				'ft_trust_h'       => array( 'text', 'عنوان نمادها', 'نمادهای اعتماد' ),
				'ft_trust'         => array( 'html', 'کد نمادهای اعتماد (اینماد، ساماندهی)', '<a referrerpolicy="origin" target="_blank" rel="noopener" href="https://trustseal.enamad.ir/?id=316428&amp;Code=ZzELxbsI0DqzV7ODEE0P"><img referrerpolicy="origin" src="https://trustseal.enamad.ir/logo.aspx?id=316428&amp;Code=ZzELxbsI0DqzV7ODEE0P" alt="نماد اعتماد الکترونیکی" loading="lazy"></a><a referrerpolicy="origin" target="_blank" rel="noopener" href="https://logo.samandehi.ir/Verify.aspx?id=344365&amp;p=xlaoaodsaodsxlaogvkadshw"><img referrerpolicy="origin" src="https://logo.samandehi.ir/logo.aspx?id=344365&amp;p=qftishwlshwlqftiwlbqujyn" alt="ساماندهی" loading="lazy"></a>' ),
				'ft_pay_h'         => array( 'text', 'عنوان پرداخت', 'پرداخت امن و اقساطی' ),
				'ft_pay'           => array( 'textarea', 'نشان‌های پرداخت (تصویر | عنوان | لینک)', "https://cdn.zarinpal.com/badges/trustLogo/1.png | دروازه پرداخت معتبر زرین‌پال | https://www.zarinpal.com/trustPage/lemomiz.com\n" . $up . "2025/08/Nopay-Logo-181x250-1.png | BMICC | \n" . $up . "2025/08/RLg1001060www.tiktarh.com_.jpg | سداد | \n" . $up . "2025/10/torobpay.png | ترب‌پی | \n" . $up . '2025/12/snapp-pay.e0f63c71.svg | اسنپ‌پی | ' ),
				'ft_copy'          => array( 'text', 'متن کپی‌رایت', '© ۱۴۰۵ لمومیز، استودیو طراحی محصول' ),
			),
		),
		'forms'      => array(
			'title'  => 'فرم‌ها و پیام‌های خطا',
			'desc'   => 'پیام‌های فارسی که به جای پیام‌های انگلیسی مرورگر («Please fill out this field» و…) زیر هر فیلد نمایش داده می‌شوند.',
			'fields' => array(
				'val_on'       => array( 'checkbox', 'بررسی فرم‌ها با پیام‌های فارسی', 1 ),
				'val_required' => array( 'text', 'فیلد خالی', 'این بخش را تکمیل کنید.' ),
				'val_select'   => array( 'text', 'گزینه انتخاب نشده', 'یک گزینه را انتخاب کنید.' ),
				'val_check'    => array( 'text', 'تیک تأیید', 'برای ادامه، این گزینه را تأیید کنید.' ),
				'val_email'    => array( 'text', 'ایمیل نامعتبر', 'نشانی ایمیل معتبر نیست؛ مثلا name@example.com' ),
				'val_short'    => array( 'text', 'متن کوتاه ({n} = حداقل)', 'دست‌کم {n} نویسه وارد کنید.' ),
				'val_pattern'  => array( 'text', 'قالب نادرست', 'قالب این بخش درست نیست.' ),
				'val_phone'    => array( 'text', 'موبایل نامعتبر', 'شماره موبایل را به شکل ۰۹۱۲۳۴۵۶۷۸۹ وارد کنید.' ),
				'val_other'    => array( 'text', 'سایر خطاها', 'مقدار این بخش معتبر نیست.' ),
				'val_toast1'   => array( 'text', 'پیام کوتاه، یک خطا', 'لطفا بخش مشخص‌شده را بررسی کنید' ),
				'val_toastn'   => array( 'text', 'پیام کوتاه، چند خطا ({n} = تعداد)', '{n} بخش نیاز به بررسی دارد' ),
			),
		),
	);
	/* Child themes can add sections / fields or change defaults here. */
	$s = apply_filters( 'lmz_settings', $s );
	return $s;
}

/**
 * Read a theme setting (falls back to its default).
 *
 * @param string $key Setting key without prefix.
 * @return mixed
 */
function lmz( $key ) {
	static $defaults = null;
	if ( null === $defaults ) {
		$defaults = array();
		foreach ( lmz_settings() as $sec ) {
			foreach ( $sec['fields'] as $k => $f ) {
				$defaults[ $k ] = $f[2];
			}
		}
	}
	$def = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return get_theme_mod( 'lmz_' . $key, $def );
}

/**
 * Multi-line setting as rows of trimmed parts ("a | b | c" per line).
 *
 * @param string $key Setting key.
 * @param int    $min Minimum number of parts per row (padded with '').
 * @return array
 */
function lmz_rows( $key, $min = 2 ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) lmz( $key ) ) as $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line ) );
		$out[] = array_pad( $parts, $min, '' );
	}
	return $out;
}

/**
 * Comma separated setting as a clean array.
 *
 * @param string $key Setting key.
 * @return array
 */
function lmz_list( $key ) {
	return array_values( array_filter( array_map( 'trim', explode( ',', (string) lmz( $key ) ) ) ) );
}
