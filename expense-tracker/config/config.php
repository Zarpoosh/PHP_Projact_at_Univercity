<?php
declare(strict_types=1);

/**
 * تنظیمات برنامه. مقادیر حساس را در محیط واقعی با متغیر محیطی بدهید.
 */
return [
    'app' => [
        'name'        => 'مدیریت هزینه',
        'debug'       => (getenv('APP_DEBUG') ?: '0') === '1',  // در تحویل نهایی 0 بماند
        'timezone'    => 'Asia/Tehran',
        'currency'    => 'تومان',
        'trust_proxy' => false,   // فقط پشت reverse proxy مطمئن true شود (برای تشخیص HTTPS)
    ],
    'db' => [
        'driver'      => getenv('DB_DRIVER') ?: 'sqlite',   // sqlite | mysql
        'sqlite_path' => getenv('DB_SQLITE_PATH') ?: __DIR__ . '/../storage/database.sqlite',
        'host'        => getenv('DB_HOST') ?: '127.0.0.1',
        'port'        => getenv('DB_PORT') ?: '3306',
        'name'        => getenv('DB_NAME') ?: 'expense_tracker',
        'user'        => getenv('DB_USER') ?: 'root',
        'pass'        => getenv('DB_PASS') ?: '',
    ],
    'session' => [
        'name'         => 'EXSESSID',
        'path'         => __DIR__ . '/../storage/sessions',
        'idle_timeout' => (int)(getenv('APP_IDLE_TIMEOUT') ?: 1800),   // ۳۰ دقیقه بی‌فعالیتی
        'max_lifetime' => (int)(getenv('APP_MAX_LIFETIME') ?: 28800),  // ۸ ساعت حداکثر عمر ورود
    ],
    'security' => [
        'max_email_attempts'   => (int)(getenv('APP_MAX_ATTEMPTS') ?: 5),  // تلاش ناموفق به ازای ایمیل
        'max_ip_attempts'      => 20,                                      // تلاش ناموفق به ازای IP
        'lockout_seconds'      => 900,                                     // پنجرهٔ قفل: ۱۵ دقیقه
        'min_password_length'  => 10,
    ],
    'per_page' => 10,
];
