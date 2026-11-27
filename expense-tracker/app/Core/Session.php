<?php
declare(strict_types=1);
namespace App\Core;

/** مدیریت امن نشست: strict mode، کوکی امن، تایم‌اوت بی‌فعالیتی و حداکثر عمر، پیام‌های flash */
final class Session
{
    public static function start(): void
    {
        $path = (string)Config::get('session.path');
        if (!is_dir($path)) {
            @mkdir($path, 0700, true);
        }
        ini_set('session.use_strict_mode', '1');     // شناسهٔ ناشناخته پذیرفته نمی‌شود
        ini_set('session.use_cookies', '1');
        ini_set('session.use_only_cookies', '1');    // شناسه در URL قبول نمی‌شود
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        ini_set('session.gc_maxlifetime', (string)(Config::get('session.max_lifetime') + 60));
        session_save_path($path);                    // پوشهٔ اختصاصی، نه /tmp مشترک
        session_name((string)Config::get('session.name'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => Request::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        self::enforceLimits();
    }

    private static function enforceLimits(): void
    {
        if (empty($_SESSION['uid'])) {
            return;
        }
        $now = time();
        $reason = null;
        if ($now - (int)($_SESSION['login_time'] ?? 0) > (int)Config::get('session.max_lifetime')) {
            $reason = 'مدت مجاز ورود به پایان رسید؛ لطفاً دوباره وارد شوید.';
        } elseif ($now - (int)($_SESSION['last_activity'] ?? 0) > (int)Config::get('session.idle_timeout')) {
            $reason = 'به‌دلیل بی‌فعالیتی از حساب خارج شدید.';
        } elseif (!hash_equals((string)($_SESSION['ua'] ?? ''), hash('sha256', Request::userAgent()))) {
            $reason = 'نشست نامعتبر است؛ لطفاً دوباره وارد شوید.';
        }
        if ($reason !== null) {
            self::destroy();
            self::start();
            self::flash('warning', $reason);
            return;
        }
        $_SESSION['last_activity'] = $now;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);   // حذف نشست قدیمی؛ مقابله با Session Fixation
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600, 'path' => $p['path'],
                'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax',
            ]);
            session_destroy();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** پیام‌های flash را یک‌بار برمی‌گرداند و پاک می‌کند */
    public static function pullFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }
}
