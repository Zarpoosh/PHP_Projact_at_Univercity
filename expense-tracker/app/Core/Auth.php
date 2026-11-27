<?php
declare(strict_types=1);
namespace App\Core;

use App\Models\User;

final class Auth
{
    private static ?array $user = null;

    public static function check(): bool
    {
        return !empty($_SESSION['uid']);
    }

    public static function id(): ?int
    {
        return self::check() ? (int)$_SESSION['uid'] : null;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        self::$user ??= User::find((int)$_SESSION['uid']);
        if (self::$user === null) {   // کاربر از دیتابیس حذف شده
            self::logout();
        }
        return self::$user;
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function login(array $user): void
    {
        Session::regenerate();              // مقابله با Session Fixation
        $_SESSION['uid'] = (int)$user['id'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['ua'] = hash('sha256', Request::userAgent());
        Csrf::rotate();
        self::$user = $user;
    }

    public static function logout(): void
    {
        self::$user = null;
        Session::destroy();
        Session::start();                   // نشست تازه برای نمایش پیام flash
    }
}
