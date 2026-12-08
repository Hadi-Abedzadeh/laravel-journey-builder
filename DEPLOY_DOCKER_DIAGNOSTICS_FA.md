# رفع خطاهای Docker / Readiness و احراز هویت (beta.22)

این نسخه بر پایه beta.21 است و شامل همه تغییرات S3 نیز می‌شود.

## تغییرات
- صفحه ایجاد Journey از ID برگشتی API و route تعریف‌شده Laravel استفاده می‌کند و دیگر به URL نامعتبر/undefined ریدایرکت نمی‌کند.
- Readiness در مسیر مستقل از middleware گروه `web` ثبت شده تا خرابی session، CSRF یا session database از رسیدن به بررسی اتصال‌ها جلوگیری نکند؛ Basic Authentication همچنان روی آن برقرار است.
- Readiness شامل بررسی امن وجود `pdo_sqlsrv`، `mongodb`، کتابخانه MongoDB، و نام connection است.
- Middleware دسترسی اکنون mode و نام کاربری/رمز را با `config('journey_builder.*')` می‌خواند، نه فراخوانی مستقیم env در زمان request.

## تنظیمات مورد نیاز سرور
در فایل .env (یا متغیرهای محیطی container)، این مقادیر توسط DevOps تنظیم شوند:
```
JOURNEY_BUILDER_DASHBOARD_ACCESS=basic
JOURNEY_BUILDER_BASIC_USERNAME=journeyadmin
JOURNEY_BUILDER_BASIC_PASSWORD="SET_A_REAL_LONG_RANDOM_PASSWORD"
```
**رمز نمونه را در Production استفاده نکنید.** مقادیر در `config/journey_builder.php` به شکل `env()` خوانده می‌شوند و با `config:cache` کش می‌شوند.

اگر config/journey_builder.php قبلاً در host منتشر شده است، فایل Published آن بررسی شود؛ اولویت با تنظیمات برنامه میزبان است.

بعد از استقرار:
```
php artisan optimize:clear
php artisan config:cache
php artisan route:list --name=jb.readiness
```

صفحه را با `/journeys/readiness` و JSON را با `/journeys/readiness?json=1` باز کنید.
JSON در صورت مشکل سلامت سرویس با وضعیت HTTP 503 بازمی‌گردد؛ HTML برای نمایش وضعیت 200 برمی‌گرداند.

اگر صفحه HTML هنوز 500 است و JSON هم 500 می‌شود، به احتمال زیاد خطا قبل از رسیدن به کنترلر و در لایه global middleware یا bootstrap Laravel است. لاگ Laravel و لاگ PHP-FPM/Nginx را با شناسه درخواست بررسی کنید. اگر JSON کار می‌کند اما HTML 500 است، احتمالاً Blade/cache/view یا middleware مخصوص HTML دخیل است.

Basic Authentication به دو هدر `Authorization` ورودی و `WWW-Authenticate` خروجی نیاز دارد. مطمئن شوید Reverse Proxy آنها را عبور می‌دهد.

**امنیت:** نسخه جدید mode=`basic` را واقعاً فعال می‌کند. حذف رمز beta.21 دیگر اعمال نمی‌شود.
