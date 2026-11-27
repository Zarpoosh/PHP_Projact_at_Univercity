# مدیریت هزینه و بودجه شخصی (PHP · MVC · Tailwind)

ثبت درآمد و هزینه، دسته‌بندی، فیلتر ماهانه، داشبورد با نمودار (Chart.js). بدون فریم‌ورک؛ فقط PHP + PDO.

## اجرا
نیاز: PHP 8.1 یا بالاتر با افزونهٔ `pdo_sqlite` (در `php.ini` خط `extension=pdo_sqlite` فعال باشد).

```
php database/migrate.php          # ساخت جدول‌ها (SQLite در storage/database.sqlite)
php -S localhost:8000 -t public   # اجرای سرور
```
سپس `http://localhost:8000` را باز کنید، ثبت‌نام کنید و وارد شوید.

- **XAMPP/Apache:** پوشه را داخل `htdocs` بگذارید و `http://localhost/expense-tracker/public/` را باز کنید (بهتر است document root روی `public` باشد).
- **MySQL:** دیتابیس `expense_tracker` را بسازید و با متغیرهای محیطی `DB_DRIVER=mysql DB_HOST DB_NAME DB_USER DB_PASS` اجرا کنید، سپس `php database/migrate.php`.
- **ویرایش ظاهر:** CSS آماده است (`public/assets/css/app.css`). برای تغییر کلاس‌های Tailwind: `npm install` و `npm run build:css`.

## معماری
```
public/index.php      تنها نقطهٔ ورود (document root)
config/               تنظیمات + routes.php
app/Core/             Router, Database(PDO), Session, Csrf, Auth, Validator, View, Controller
app/Controllers/      منطق (Auth, Dashboard, Transaction, Category)
app/Models/           فقط کوئری‌ها (User, Category, Transaction, LoginAttempt)
app/Views/            فقط HTML + Tailwind (layouts, partials قابل‌استفادهٔ مجدد: input, select, pagination, txn_item)
database/             schema + migrate
tests/security_test.sh
```
افزودن قابلیت جدید = یک Route + Controller + Model + View؛ بدون دست‌زدن به هسته.

## موارد امنیتی
| مورد | پیاده‌سازی |
|---|---|
| SQL Injection | PDO با prepared statement واقعی (`EMULATE_PREPARES=false`)؛ ورودی هیچ‌جا به SQL الحاق نمی‌شود |
| رمز عبور | `password_hash` (bcrypt, cost 12) و `password_verify`؛ rehash خودکار؛ حداقل ۱۰ نویسه با حرف و عدد |
| Brute-force | قفل ۱۵ دقیقه‌ای پس از ۵ تلاش ناموفق (ایمیل) / ۲۰ تلاش (IP)؛ پیام خطای یکسان + `password_verify` ساختگی برای ایمیل ناموجود |
| نشست | strict mode، فقط کوکی، `HttpOnly`، `SameSite=Lax`، `Secure` در HTTPS، پوشهٔ نشست اختصاصی، تغییر شناسه پس از ورود، تایم‌اوت بی‌فعالیتی (۳۰ دقیقه) و حداکثر عمر (۸ ساعت)، اتصال به User-Agent |
| CSRF | توکن تصادفی نشست برای همهٔ POST ها (بررسی خودکار در Router)؛ خروج و حذف فقط POST |
| XSS | همهٔ خروجی‌ها با `e()` (`htmlspecialchars`)؛ CSP بدون `unsafe-inline` (CSS و JS و Chart.js محلی‌اند، بدون CDN) |
| IDOR | همهٔ کوئری‌ها با `user_id`؛ دسترسی به دادهٔ دیگران 404 می‌دهد؛ دستهٔ تراکنش باید مال همان کاربر باشد |
| هدرها | CSP، X-Frame-Options، nosniff، Referrer-Policy، Permissions-Policy، HSTS (در HTTPS)، `Cache-Control: no-store` |
| خطاها | `display_errors` خاموش؛ جزئیات فقط در `storage/logs/app.log` |
| فایل‌ها | کد و تنظیمات بیرون از `public`؛ `.htaccess` برای Apache؛ دیتابیس با دسترسی 0600 |

## آزمون
`bash tests/security_test.sh` (نیاز: php و curl) — ۶۷ آزمون: هدرها، کوکی، CSRF، اعتبارسنجی، XSS، IDOR، SQLi، قفل brute-force، Session Fixation، انقضای نشست و دسترسی به فایل‌های داخلی.

## محدودیت‌ها
- در محیط واقعی حتماً از **HTTPS** استفاده کنید تا `Secure` و HSTS فعال شوند (روی HTTP محلی عمداً غیرفعال‌اند).
- تأیید ایمیل، بازیابی رمز و محدودیت نرخ برای ثبت‌نام پیاده نشده است.
- تاریخ‌ها میلادی ذخیره و نمایش داده می‌شوند و مبلغ‌ها عدد صحیح‌اند (بدون اعشار).
