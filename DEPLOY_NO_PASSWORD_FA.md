# Journey Builder — داشبورد بدون رمز عبور

این نسخه فقط Middleware مسیرهای وب داشبورد (`routes/web.php`) را بدون نیاز به نام کاربری یا رمز عبور عبور می‌دهد. مقدار `JOURNEY_BUILDER_DASHBOARD_ACCESS=basic` و رمز قبلی موجود در `.env` حتی اگر در config cache باشد برای این Middleware نادیده گرفته می‌شود. هیچ نیازی به ویرایش `.env` سرور نیست.

**هشدار:** هر کسی که بتواند به URL داشبورد دسترسی پیدا کند، می‌تواند عملیات مدیریتی انجام دهد. محدودیت دسترسی به یک کامپیوتر باید در فایروال / Reverse Proxy / VPN واقعاً اعمال و آزمایش شود. این نسخه جایگزین کنترل دسترسی شبکه نیست.

## انتشار پکیج (مخزن پکیج، برنچ main)

```bash
git switch main
git add src/Http/Middleware/DashboardAccess.php tests/DashboardAccessTest.php DEPLOY_NO_PASSWORD_FA.md
git commit -m "fix: allow dashboard access without basic authentication"
git push origin main
# پس از اطمینان از موجود نبودن tag:
git tag -a v0.3.4-beta.19 -m "Dashboard without basic authentication"
git push origin v0.3.4-beta.19
```

## پروژه میزبان (datasyncer، برنچ develop)

بعد از انتشار نسخه در Packagist و در دسترس بودن مخزن‌های Composer در لوکال:

```bash
composer require "hadiabedzadeh/laravel-journey-builder:v0.3.4-beta.19" -W --prefer-dist
php scripts/normalize-journey-jfrog.php
php scripts/normalize-journey-jfrog.php --check
# فایل composer.lock را بررسی کنید؛ ZIP نسخه جدید باید از JFrog قابل دانلود باشد.
git add composer.json composer.lock
git commit -m "chore: update journey builder to beta.19 via jfrog"
git push origin develop
```

روی سرور پس از دریافت develop:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan optimize:clear
php artisan config:cache
```

اگر OPcache یا PHP-FPM هنوز کد قبلی را نگه می‌دارد، سرویس را از طریق DevOps reload کنید. تنظیمات احراز هویت مستقل که ممکن است در برنامه میزبان یا Reverse Proxy تعریف شده باشند، با این تغییر حذف نمی‌شوند.
