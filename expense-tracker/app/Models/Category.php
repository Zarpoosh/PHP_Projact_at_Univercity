<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

final class Category
{
    private const DEFAULTS = ['حقوق و درآمد', 'خوراک', 'حمل‌ونقل', 'قبوض', 'سلامت', 'سرگرمی', 'خرید', 'سایر'];

    public static function allForUser(int $uid): array
    {
        return Database::all(
            'SELECT c.id, c.name, COUNT(t.id) AS txn_count
               FROM categories c LEFT JOIN transactions t ON t.category_id = c.id
              WHERE c.user_id = ? GROUP BY c.id, c.name ORDER BY c.name', [$uid]);
    }

    public static function findForUser(int $id, int $uid): ?array
    {
        return Database::one('SELECT id, name FROM categories WHERE id = ? AND user_id = ?', [$id, $uid]);
    }

    public static function nameExists(int $uid, string $name): bool
    {
        return Database::value('SELECT 1 FROM categories WHERE user_id = ? AND name = ?', [$uid, $name]) !== null;
    }

    public static function create(int $uid, string $name): int
    {
        return Database::insert('INSERT INTO categories (user_id, name) VALUES (?, ?)', [$uid, $name]);
    }

    public static function delete(int $id, int $uid): void
    {
        Database::run('DELETE FROM categories WHERE id = ? AND user_id = ?', [$id, $uid]);
    }

    public static function countTransactions(int $id, int $uid): int
    {
        return (int)Database::value(
            'SELECT COUNT(*) FROM transactions WHERE category_id = ? AND user_id = ?', [$id, $uid]);
    }

    public static function seedDefaults(int $uid): void
    {
        foreach (self::DEFAULTS as $name) {
            self::create($uid, $name);
        }
    }
}
