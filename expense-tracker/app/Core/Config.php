<?php
declare(strict_types=1);
namespace App\Core;

/** دسترسی به تنظیمات با کلید نقطه‌ای: Config::get('db.driver') */
final class Config
{
    private static ?array $items = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        self::$items ??= require BASE_PATH . '/config/config.php';
        $value = self::$items;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}
