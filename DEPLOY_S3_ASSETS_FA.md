# Journey Builder assets on Arvan S3 (beta.20)

این نسخه بدون تغییر فایل `.env` برنامه میزبان، استایل‌ها، جاوااسکریپت و فونت را از S3 می‌خواند.

Base URL:

`https://s3.ir-thr-at1.arvanstorage.ir/farabi-amoozin/marketingplus/public/vendor/journey-builder/`

## مسیرهای مورد انتظار روی S3

```text
css/style.css
css/journey-builder-pro.css
css/vazirmatn-fanum.woff2
js/builder.js
```

فونت در همان پوشه CSS قرار دارد، چون هر دو فایل CSS آن را با `url('./vazirmatn-fanum.woff2')` فراخوانی می‌کنند.

فایل ZIP جداگانه `journey-builder-s3-assets-beta20.zip` شامل همین ساختار پوشه‌هاست. پوشه‌های `css` و `js` را زیر مسیر Base URL آپلود یا جایگزین کنید.

اگر ساختار واقعی شما متفاوت است، در `resources/views` یا `config/journey_builder.php` باید مسیرها را متناسب تغییر داد. آدرس پایه را می‌توان از config برنامه Laravel override کرد؛ تغییری در .env لازم نیست.

اطمینان حاصل کنید فایل‌ها به صورت عمومی با HTTPS قابل دسترس هستند، Content-Type درست (text/css, application/javascript, font/woff2) دارند و CORS مناسب برای فونت فعال است. پاسخ‌های 403/404 در S3 با تغییر کد پکیج حل نمی‌شوند.

نسخه beta.19 بدون رمز عبور حفظ شده است. این انتشار فقط آدرس فایل‌های استاتیک را تغییر می‌دهد؛ APIها و مسیرهای Laravel تغییر نکرده‌اند.

## انتشار

پکیج را روی main مخزن laravel-journey-builder پوش کنید و پس از بررسی، تگ نسخه بعدی `v0.3.4-beta.20` را منتشر کنید. در پروژه datasyncer روی develop نسخه جدید را در Composer نصب، سپس `php scripts/normalize-journey-jfrog.php` را اجرا کنید.
