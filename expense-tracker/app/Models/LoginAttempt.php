<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/** محدودسازی تلاش ورود (Brute-force) بر اساس ایمیل و IP */
final class LoginAttempt
{
    public static function isLocked(string $email, string $ip): bool
    {
        $since = time() - (int)Config::get('security.lockout_seconds');
        Database::run('DELETE FROM login_attempts WHERE attempted_at < ?', [$since - 86400]);
        $byEmail = (int)Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at >= ?', [strtolower($email), $since]);
        $byIp = (int)Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at >= ?', [$ip, $since]);
        return $byEmail >= (int)Config::get('security.max_email_attempts')
            || $byIp >= (int)Config::get('security.max_ip_attempts');
    }

    public static function recordFailure(string $email, string $ip): void
    {
        Database::run('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (?, ?, ?)',
            [strtolower(substr($email, 0, 190)), $ip, time()]);
    }

    public static function clear(string $email): void
    {
        Database::run('DELETE FROM login_attempts WHERE email = ?', [strtolower($email)]);
    }
}
