# راهنمای رفع خطای 403 در حالت Basic Authentication

## تغییرات کد پکیج

در `src/Http/Middleware/DashboardAccess.php` اکنون حالت `basic` پشتیبانی می‌شود. در `config/journey_builder.php` متغیرهای نام کاربری و رمز عبور تعریف شده‌اند. هیچ تغییر دستی در `vendor` مورد نیاز نیست.

## تنظیمات برنامه میزبان (روی سرور)

در فایل `.env` **برنامه Laravel میزبان** (نه پوشه vendor) این متغیرها را تنظیم کنید:

```dotenv
JOURNEY_BUILDER_DASHBOARD_ACCESS=basic
JOURNEY_BUILDER_BASIC_USERNAME=journeyadmin
JOURNEY_BUILDER_BASIC_PASSWORD="REPLACE_WITH_LONG_UNIQUE_SECRET"
```

فقط از HTTPS استفاده کنید و رمز نمونه را با یک رمز تصادفی قوی جایگزین کنید. رمزها را در Git commit نکنید. اگر پروکسی جلوی PHP قرار دارد، باید هدر `Authorization` را به برنامه برساند. اگر فایل `config/journey_builder.php` قبلاً روی برنامه میزبان publish شده، آن را با نسخه جدید هماهنگ کنید یا کلیدهای `basic_username` و `basic_password` را اضافه کنید. نسخه جدید پکیج به صورت عادی مقادیر پیش‌فرض را merge می‌کند، ولی تنظیمات منتشرشده یا کش‌شده ممکن است مقدارهای قدیمی را نگه دارند.

بعد از نصب نسخه به‌روز در سرور:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:list --path=journeys
```

در صفحه `/journeys` باید درخواست نام کاربری و رمز مرورگر نمایش داده شود (401 در اولین درخواست، 200 پس از ورود صحیح). اگر هنوز همان متن خطای 403 نمایش داده شود، `config('journey_builder.dashboard_access')` در runtime مقدار `basic` ندارد، یا سرور کد قدیمی را اجرا می‌کند. با دستورات زیر **روی سرور** بررسی کنید:

```bash
php artisan tinker --execute="dump(config('journey_builder.dashboard_access'), (bool) config('journey_builder.basic_username'), (bool) config('journey_builder.basic_password'));"
```

رمز عبور را در خروجی لاگ‌ها نمایش ندهید. اگر runtime با FPM/Octane/worker کد قدیمی نگه داشته، پس از deploy فرآیند مربوطه را با روش استاندارد تیم DevOps restart/reload کنید.

## Git / branch develop

این فایل‌ها را در **مخزن خود پکیج** commit کنید و روی develop push کنید. تغییر دادن `vendor/` در برنامه میزبان روش قابل اتکا نیست.

```bash
git switch develop
git add src/Http/Middleware/DashboardAccess.php config/journey_builder.php tests/DashboardAccessTest.php README.md DEPLOY_BASIC_AUTH_FA.md
git commit -m "fix: support basic authentication for journey dashboard"
git push origin develop
```

## نصب از JFrog روی سرور بدون اینترنت عمومی

آدرس `https://jfrog.farabixo.tech/artifactory/api-github/repos/` لزوماً endpoint ریپازیتوری Composer/Packagist نیست. باید Artifactory برای metadata و دریافت archive پکیج تنظیم باشد، و **همه وابستگی‌های Composer** یا از قبل در artifact/cache موجود باشند یا از JFrog قابل دریافت باشند. تنها push به GitHub یا ثبت روی Packagist تضمین نمی‌کند که سرور بدون اینترنت عمومی قادر به resolve/download نسخه جدید باشد.

برای شاخه develop محدودیت نسخه پروژه میزبان باید `dev-develop` (یا alias مناسب) را اجازه بدهد. در پروژه میزبان `composer.lock` باید در محیط متصل و با repositoryهای معتبر به‌روزرسانی و commit شود؛ سپس سرور از JFrog با lock یکسان `composer install` انجام دهد. برای نصب‌های branch-based، JFrog باید commit جدید را ایندکس و archive آن را سرو کند. بررسی کنید نسخه نصب‌شده در `vendor/composer/installed.json` واقعاً commit جدید باشد.

**توجه:** انتشار صرفاً روی `develop` به‌معنی به‌روزرسانی خودکار نسخه stable در Packagist نیست. اگر برنامه میزبان نسخه tag شده را مصرف می‌کند، انتشار نسخه جدیدِ tag شده و آپدیت lock لازم است.
