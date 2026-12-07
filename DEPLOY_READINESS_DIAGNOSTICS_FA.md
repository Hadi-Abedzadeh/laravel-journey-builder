# Readiness diagnostics (beta.21)

این نسخه فقط کنترلر Readiness و تست‌های آن را تغییر می‌دهد. دسترسی داشبورد بدون رمز و مسیر فایل‌های CSS/JS/فونت در S3 مانند نسخه beta.20 باقی می‌ماند.

- `GET /journeys/readiness` برای مشکلات SQL Server و MongoDB صفحه HTML با وضعیت هر اتصال و HTTP 200 نشان می‌دهد.
- `GET /journeys/readiness?json=1` در صورت خطا HTTP 503 همراه با JSON ساختاریافته برمی‌گرداند.
- در خروجی عمومی متن خام خطای دیتابیس، آدرس سرور، رمز و URI اتصال قرار نمی‌گیرد. علت‌های متداول به راهنمای قابل فهم تبدیل می‌شوند.
- شناسه پیگیری هر خطا در صفحه و در `storage/logs/laravel.log` ثبت می‌شود. در لاگ فقط نام استثناء، کد و نام بررسی نوشته می‌شود؛ متن خام استثناء لاگ نمی‌شود.
- اگر رندر Blade شکست بخورد، یک صفحه جایگزین HTML با پیام خطا نمایش داده می‌شود.
- Readiness فقط اتصال و وجود کالکشن‌ها را می‌سنجد و چیزی در دیتابیس تغییر نمی‌دهد.

## استقرار

1. سورس پکیج را روی برنچ `main` Push کنید، سپس Tag جدید `v0.3.4-beta.21` بسازید.
2. در پروژه میزبان روی `develop` نسخه جدید را در Composer نصب کنید؛ پس از آپدیت موفق `composer.lock`، اسکریپت `scripts/normalize-journey-jfrog.php` را اجرا کنید.
3. فایل‌های `composer.json` و `composer.lock` را روی `develop` Push کنید.
4. روی سرور `composer install --no-dev --prefer-dist` و `php artisan optimize:clear` / `php artisan config:cache` را اجرا کنید. در صورت استفاده از OPcache، سرویس PHP را reload کنید.

اگر حتی با این نسخه خود مسیر Readiness خطای 500 بدهد، خطا احتمالاً *قبل از ورود به کنترلر* (مثل middleware، bootstrap، session یا route cache) رخ می‌دهد. در این صورت بررسی `storage/logs/laravel.log` یا لاگ PHP لازم است.

**امنیت:** این نسخه نام کاربری/رمز لازم ندارد، بنابراین دسترسی شبکه‌ای به داشبورد را حتماً در فایروال یا Reverse Proxy محدود نگه دارید.
