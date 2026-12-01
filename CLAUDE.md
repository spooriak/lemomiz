# CLAUDE.md، Lemomiz Finance Dashboard

افزونه‌ی وردپرس داشبورد مالی فروشگاه لمومیز (lemomiz.com، ووکامرس، فارسی و RTL، تقویم شمسی). این فایل را Claude Code در شروع هر جلسه می‌خواند.
تاریخچه‌ی نسخه‌ها و تصمیم‌ها در `HISTORY.md` است. راهنمای انتقال به کامپیوتر محلی در `HANDOFF.md` است.

## ۱. قواعد کار (همیشه)
- همیشه **فارسی** جواب بده. نام تابع و کد انگلیسی می‌ماند. گزارش‌ها کوتاه و ساختارمند.
- کامنت کد **فقط انگلیسی**، کوتاه و طبیعی. متن رابط کاربری فارسی.
- کد موجود را **patch** کن، بازنویسی نکن. منطق مالی، نام‌ها و جریان کار را بدون درخواست صریح تغییر نده؛ اگر تغییری روی منطق مالی اثر دارد، اول گزارش بده. هیچ داده یا جدولی حذف نشود.
- WordPress Coding Standards، پیشوند `lemomiz_fd_` / `Lemomiz_FD_` / `lmz-`، `$wpdb->prepare` برای هر مقدار پویا.
- امنیت: sanitize ورودی، escape خروجی، nonce **و** capability با هم، بدون نشت اطلاعات حساس در JS.
- موبایل باید عالی کار کند: بعد از هر تغییر ظاهری پهنای ۳۲۰ تا ۱۹۲۰ بدون اسکرول افقی چک شود.
- هیچ‌وقت نگو «تست شد» مگر واقعاً اجرا شده باشد؛ پیاده‌شده و نیازمند تست را جدا گزارش کن.
- **تحویل:** نسخه را دو جا بالا ببر (هدر `Version:` و ثابت `LEMOMIZ_FD_VERSION` در `lemomiz-finance-dashboard.php`؛ تغییر نسخه dbDelta و مهاجرت‌ها را خودکار اجرا می‌کند). `bash dev/build-zip.sh` ← `dist/lemomiz-finance-dashboard-X.Y.Z.zip`. فقط ZIP افزونه تحویل شود (APK و ZIP پروژه لازم نیست).
- هر تغییر را روی شاخه‌ی `finance-plugin` مخزن `spooriak/lemomiz` commit و push کن.

## ۲. وضعیت سورس
سورس در 1.19.7 از بسته‌ی minify‌شده‌ی 1.19.6 بازسازی شد (فضای کاری قبلی پاک شده بود): PHP، JS، CSS و قالب‌ها با prettier خوانا شده‌اند (`.prettierrc.json`)، کامنت ندارند و نام‌های محلی JS کوتاه‌اند. در ماژول فاکتور: `S` = ساخت ردیف، `E` = پر کردن فرم، `k` = خواندن فرم، `R` = ساخت صفحه‌های PDF، `U` = ذخیره، `A` = شماره‌ی برگه. تابع‌های تازه را با نام خوانا و یک کامنت کوتاه انگلیسی بنویس. سورس وب‌اپ React (`app/`) و پوسته‌ی اندروید در این مخزن نیستند؛ فقط خروجی ساخته‌شده‌ی اپ در `plugin/.../app-dist` هست.

## ۳. ساختار
```
plugin/lemomiz-finance-dashboard/   سورس افزونه (همین را ویرایش کن)
dev/build-zip.sh                     lint + حذف کامنت PHP (dev/strip-php.php) + minify JS/CSS ← dist/
dev/tools/                           prettier، terser، csso  (cd dev/tools && npm ci)
dev/harness/                         هارنس تست بدون وردپرس (stub و داده‌ی جعلی)
dev/test-discount.php                تست تخفیف ردیف فاکتور
```
| فایل | مسئولیت |
|---|---|
| `includes/class-plugin.php` | bootstrap؛ با تغییر نسخه `create_tables` و migrate |
| `includes/class-database.php` | همه‌ی CREATE TABLEها (dbDelta)؛ `table($key)` ← `wp_lemomiz_finance_{key}` |
| `includes/class-admin-app.php` | منو، مسیریابی view، `render_month_panes` (نوار ماه‌ها)، `month_tab_sums`، `view_url()` |
| `includes/class-ajax.php` | **تنها** endpoint AJAX (`wp_ajax_lemomiz_finance`)؛ `dispatch()` با nonce + `can()` + map مسیرها + محافظ `req_id`؛ مسیرهای فقط‌خواندنی در `$read_only` |
| `includes/class-finspace.php` | فضاها، حساب‌ها، `balances()`، `ledger()`، `gateway_inflows()`، `space_debts()`، `account_parts()` / `account_html()` / `account_options()` |
| `includes/class-gateway.php` | مدل‌های درگاه، اقساط دریافتنی، تسویه‌ی ماهانه، کارت‌به‌کارت، `month_cash()`، `monthly_aggregate()`، `month_receivables()` |
| `includes/class-invoice.php` | فاکتور و پیش‌فاکتور، شماره‌گذاری، `row_discount()` |
| `includes/class-calculator.php` | گزارش ماهانه و سالانه (کش transient)، `payments_year()` |
| `includes/class-woocommerce-reader.php` | خواندن فروش ووکامرس، برچسب پستی، کاتالوگ عمده |
| `includes/class-pwa.php` | وب‌اپ `/lemomiz-app/`، ورود با محدودیت تلاش |
| `includes/class-license.php` | لایسنس آفلاین؛ **فعلاً اعمال نمی‌شود** (`ENFORCE = false`) |
| `includes/class-api.php`, `class-api-events.php` | REST فقط‌خواندنی «اتصال به افزونه سبد» (`lemomiz-fd/v1`) |
| `includes/class-ui.php` | `icon()`، `info()`، `account_tag()`، `millions_label()` و … |
| `includes/class-translit.php` | نام لاتین ← فارسی (`name_to_fa`) |
| `includes/class-jalali.php` | تاریخ شمسی، `money()`، `to_persian_digits()` |
| `templates/*.php` | یک قالب برای هر view؛ `partials/popup-*.php` پاپ‌آپ‌های مشترک |
| `assets/js/admin-app.js` | تمام JS (یک IIFE) |
| `assets/css/admin-app.css` | تمام CSS؛ هر نسخه بخش جدیدش را **به انتهای فایل** اضافه می‌کند (`/* ===== 1.19.8 ===== */`) |

Viewها: dashboard، notifications، products، sales، customers، expenses، loans، finspace («اعضا و حساب‌ها»)، gateways («تسویه درگاه‌ها»)، report (ماهانه/سالانه)، settings (تب‌ها: general، categories، reserves، label، gateways، api «اتصال به افزونه سبد» فقط manage_options)، backup.

## ۴. الگوها
- **مسیر AJAX:** به `$map` در `dispatch()` اضافه کن، یک `private static function` بنویس، با `wp_send_json_success(['message' => ...])` / `wp_send_json_error(..., 400)` جواب بده؛ فقط‌خواندنی را به `$read_only` اضافه کن. JS: `a({route: ..., ...}, function (ok, data) {})` (همان `post()`؛ nonce و req_id را خودش اضافه می‌کند).
- **پاپ‌آپ:** `<div class="lmz-popup" id="lmz-pop-X" hidden><div class="lmz-popup-card">…` (آیکن تزئینی `popup_art` از 1.19.8 حذف شد؛ دوباره اضافه نکن). باز کردن با `data-lmz-open="#lmz-pop-X"`. فرم: `<form class="lmz-ajax-form lmz-form" data-route="...">`. ویرایش: `.lmz-edit` با `data-target` و `data-json`. حذف: `.lmz-del` با `data-route`، `data-id`، `data-confirm`.
- **مودال سبک (ساخته‌شده با JS):** داخل `#lmz-modal-root`: `lmz-modal-overlay` > `lmz-modal-box` (پهن: `lmz-modal-wide`)؛ بستن با `.lmz-modal-close`، کلیک روی پس‌زمینه یا Escape.
- **نمایش حساب:** همه‌جا فقط نام حساب + تگ صاحبش (`Lemomiz_FD_Finspace::account_html($id)`). در selectها حساب‌ها زیر `<optgroup>` نام هر شخص (`account_options()`). متن ساده: «نام (صاحب)».
- **فهرست‌ها:** `.lmz-panel.lmz-list` > `.lmz-list-head` (عنوان داخل کارت) > `form.lmz-list-tools` > جدول > `.lmz-list-foot`. تب داخل کارت `lmz-seg-tabs lmz-scope-tabs`؛ تب پوشه‌ای `lmz-ftabs` فقط بالای تنظیمات. ردیف جمع: `tfoot > tr.lmz-row-total`.
- **صفحه‌های ماهانه:** sales، personnel، gateways، expenses با `render_month_panes`؛ بخش‌های مستقل از ماه بین `<!--lmz-shared:top|bottom|foot-->` و `<!--/lmz-shared-->`.
- **طراحی:** رنگ‌ها فقط از توکن‌های اول `admin-app.css` (`--lmz-brand` و …)؛ فونت Vazirmatn؛ آیکن فقط SVG خطی `Lemomiz_FD_UI::icon()`، ایموجی نه؛ در متن نمایشی «—» نه، جداکننده «،» و جای خالی «-». زرد برند `#ffc832`.
- **PDF** (فاکتور A5 افقی، برچسب پستی، کاتالوگ): `LmzPdf` متن را با SVG foreignObject روی canvas می‌کشد و jsPDF خروجی می‌گیرد؛ html2canvas ممنوع (حروف فارسی را خراب می‌کند).

## ۵. مدل مالی (حساس؛ بدون درخواست صریح تغییر نده)
- **موجودی حساب** (`balances()`): opening + in − out. ورودی: deposit، مقصد transfer، `gateway_inflows()` (تسویه‌ی درگاه، واریز لحظه‌ای درگاه نقدی، کارت‌به‌کارت)، `to_account_id` حقوق. خروجی: withdrawal، مبدأ transfer، هزینه‌ی محقق‌شده با حساب، `account_id` حقوق، قسط وام پرداخت‌شده.
- **حساب واریز درگاه:** حساب مدل «پیش‌فرض» است؛ هر تسویه‌ی ماهانه و هر قسط می‌تواند حساب خودش را داشته باشد (`settlement_splits`). عوض‌کردن حساب پیش‌فرض، گذشته را روی حساب قبلی پین می‌کند (`pin_past_account`).
- **اقساط درگاه:** هر سفارش با عنوان/شناسه‌ی روش پرداخت و کلیدواژه‌ها به یک مدل وصل می‌شود (`match_model_for`؛ کارت‌به‌کارت جداست؛ بازه‌ی تاریخ مدل رعایت می‌شود). فقط وضعیت‌های معتبر (پیش‌فرض completed، processing). اقساط بر اساس **سررسید** در ماه‌ها گروه می‌شوند (`due_date_for`)، نه تاریخ سفارش. اقساط موجود دوباره ساخته نمی‌شوند مگر با «بازسازی» مدل.
- **مالکیت:** هر حساب در یک فضاست (کسب‌وکار، شخصی هر عضو، مشترک). «انتقال حساب» فقط `space_id` را عوض می‌کند.
- **طلب و بدهی عضو** (`space_debts()`)، **حقوق** (`salary_for`، `salary_timeline` FIFO فقط نمایشی)، **ذخایر** از صفر (مانده‌ی سال‌های قبل حذف شد).
- **جدول قدیمی `loan_payments`:** روی موجودی اثر ندارد ولی در `recalc_loan_balance()` هنوز حساب می‌شود؛ تصمیمش با کاربر است، دست نزن.

## ۶. دیتابیس و API
- پیشوند جدول‌ها `wp_lemomiz_finance_`. تغییر schema: ستون در `create_tables()` + بالا بردن نسخه. مهاجرت داده در `Lemomiz_FD_Migrate` با option یک‌بار مصرف (در `uninstall.php` هم پاک شود). چیز محرمانه در `wp_options` با autoload=no، نه جدول settings. uninstall جدول‌ها را فقط با `LEMOMIZ_FD_DROP_TABLES` پاک می‌کند.
- REST «افزونه سبد»: فقط GET، پیش‌فرض خاموش، HMAC-SHA256 در `permission_callback`. **قانون طلایی:** opening + رویدادهای ورودی − خروجی = `balances()`؛ هر تغییر در `balances()` یا `gateway_inflows()` باید در `class-api-events.php` هم اعمال شود. PII مشتری و `note` در خروجی ممنوع.

## ۷. تست
- `php dev/test-discount.php`: ۱۱ تست تخفیف فاکتور، بدون وردپرس.
- هارنس: `php -S 127.0.0.1:8899 dev/harness/router.php`؛ صفحه‌ها: `/?lmz_invoice=9001` (پاپ‌آپ فاکتور)، `/gateways` (قالب واقعی تسویه درگاه‌ها با داده‌ی جعلی)، `/popups` (پاپ‌آپ ثبت تراکنش و تراکنش حساب). داده‌ی نمونه در `dev/harness/fixtures.php`. با `LMZ_PLUGIN_DIR=dev/build/lemomiz-finance-dashboard` نسخه‌ی build را تست کن.
- روی کامپیوتر محلی: اگر دسترسی مرورگرِ واردشده به پیشخوان سایت هست (Claude in Chrome)، بررسی روی داده‌ی واقعی را ترجیح بده؛ فقط بخوان، چیزی را روی سایت واقعی ذخیره یا حذف نکن مگر کاربر صریحاً بخواهد.
- **چک‌لیست بعد از هر تغییر:** `php -l` و `node --check` (داخل build-zip)، تست‌ها، اسکرین‌شات دسکتاپ و موبایل با overflow صفر، ساخت ZIP، commit و push.

## ۸. موارد باز
- `loan_payments` (بالا). لایسنس غیرفعال تا کاربر معماری را بگوید.
- `dev/license/private.key` و keystore اندروید در محیط قبلی بودند و از دست رفتند؛ اگر کاربر نسخه‌ای دارد، هرگز در git نگذار.
- اسناد قبلی `docs/API.md` (قرارداد API افزونه سبد) از دست رفته؛ کد مرجع `class-api.php` است.
