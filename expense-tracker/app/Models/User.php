<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

final class User
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT id, name, email FROM users WHERE id = ?', [$id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = ?', [strtolower($email)]);
    }

    public static function create(string $name, string $email, string $hash): int
    {
        return Database::insert(
            'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)',
            [$name, strtolower($email), $hash]
        );
    }

    public static function updateHash(int $id, string $hash): void
    {
        Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }
}
