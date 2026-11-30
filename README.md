# Parsian Commerce Backend

بک‌اند سامانه سفارش‌گیری و فروش استعلامی قطعات صنعتی و خودرویی پارسیان (Laravel + PostgreSQL + Sanctum + Scramble).

## مشخصات و مستندات مرجع
- [سند مهندسی معماری پایگاه‌داده و مشخصات جداول سامانه پارسیان.md](./سند%20مهندسی%20معماری%20پایگاه_داده%20و%20مشخصات%20جداول%20سامانه%20پارسیان.md)
- [سند جامع مهندسی مشخصات و ساختار APIهای سامانه پارسیان.md](./سند%20جامع%20مهندسی%20مشخصات%20و%20ساختار%20APIهای%20سامانه%20پارسیان.md)

## راه‌اندازی محیط توسعه (Development Setup)

### ۱. راه‌اندازی پایگاه‌داده (PostgreSQL 17 با Docker)
دیتابیس با پشتیبانی پیش‌فرض از `UTF-8` و اکستنشن `pg_trgm` (برای جست‌وجوی سریع در کاتالوگ محصولات و پشتیبانی از `JSONB/GIN`) روی پورت `5433` بالا می‌آید:

```bash
docker compose up -d db
```

### ۲. تنظیم فایل محیطی و اجرای مایگریشن‌ها
```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
```

### ۳. اجرای سرور توسعه
```bash
php artisan serve
```

> **نکته:** در صورت نبود PHP روی سیستم میزبان، می‌توانید با کانتینر PHP سازگار (دارای `pdo_pgsql`) و `--network host` دستورات `artisan` را اجرا کنید.

## مستندات خودکار API (Scramble)
پس از بالا آمدن سرور توسعه، مستندات OpenAPI به‌صورت خودکار در مسیرهای زیر در دسترس است:
- UI: `http://localhost:8000/docs/api`
- OpenAPI JSON: `http://localhost:8000/docs/api.json`
- Health Check: `GET http://localhost:8000/api/v1/health`

## پنل مدیریت (Filament Admin Module)
پنل ادمین به‌صورت ماژول جداگانه (`app/Providers/Filament/AdminPanelProvider.php` و فضای نام `App\Filament`) روی مسیر زیر فعال است:
- آدرس پنل: `http://localhost:8000/admin`
- ساخت کاربر ادمین اولیه در محیط توسعه:
```bash
php artisan make:filament-user
```
