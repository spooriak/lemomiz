# CLAUDE.md، Lemomiz Finance Dashboard

- همیشه فارسی جواب بده؛ کامنت کد فقط انگلیسی. کد موجود را patch کن؛ منطق مالی را بدون درخواست صریح تغییر نده.
- امنیت: sanitize/escape، nonce + capability. موبایل ۳۲۰ تا ۱۹۲۰ بدون اسکرول افقی.
- هر تحویل: نسخه را در هدر `Version:` و `LEMOMIZ_FD_VERSION` بالا ببر؛ `bash dev/build-zip.sh` ← `dist/lemomiz-finance-dashboard-X.Y.Z.zip`. فقط ZIP افزونه تحویل شود.
- ادعای «تست شد» فقط وقتی واقعاً اجرا شده.

## وضعیت سورس (از 1.19.7)
سورس از بسته‌ی minify‌شده‌ی 1.19.6 بازسازی شده است: فرمت با prettier (`.prettierrc.json`)، بدون کامنت، و نام‌های محلی JS کوتاه‌اند (مثلاً در ماژول فاکتور `S` = ساخت ردیف، `E` = پر کردن فرم، `k` = خواندن فرم، `R` = ساخت صفحه‌های PDF، `U` = ذخیره). تابع‌های تازه را با نام خوانا بنویس.

## تست
- `php dev/test-discount.php`: تخفیف ردیف فاکتور، بدون نیاز به وردپرس (stubها در `dev/harness/`).
- `php -S 127.0.0.1:8899 dev/harness/router.php` سپس `/?lmz_invoice=9001`: پاپ‌آپ واقعی فاکتور با CSS/JS افزونه و یک سفارش جعلی. با `LMZ_PLUGIN_DIR=dev/build/lemomiz-finance-dashboard` نسخه‌ی build را تست کن.
- نصب وردپرس کامل در این محیط مجاز نشد؛ تست‌های قبلی (API، حساب‌ها، بکاپ) فعلاً قابل اجرا نیستند.
