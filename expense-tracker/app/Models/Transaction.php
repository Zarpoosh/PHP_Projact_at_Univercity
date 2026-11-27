<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

/** همهٔ متدها user_id را اعمال می‌کنند تا کاربر فقط داده‌های خودش را ببیند (جلوگیری از IDOR) */
final class Transaction
{
    public static function findForUser(int $id, int $uid): ?array
    {
        return Database::one('SELECT * FROM transactions WHERE id = ? AND user_id = ?', [$id, $uid]);
    }

    public static function create(int $uid, array $d): int
    {
        return Database::insert(
            'INSERT INTO transactions (user_id, category_id, type, amount, note, txn_date) VALUES (?,?,?,?,?,?)',
            [$uid, $d['category_id'], $d['type'], $d['amount'], $d['note'] ?: null, $d['txn_date']]);
    }

    public static function update(int $id, int $uid, array $d): void
    {
        Database::run(
            'UPDATE transactions SET category_id=?, type=?, amount=?, note=?, txn_date=? WHERE id=? AND user_id=?',
            [$d['category_id'], $d['type'], $d['amount'], $d['note'] ?: null, $d['txn_date'], $id, $uid]);
    }

    public static function delete(int $id, int $uid): void
    {
        Database::run('DELETE FROM transactions WHERE id = ? AND user_id = ?', [$id, $uid]);
    }

    /** @return array{0: string, 1: array} */
    private static function where(int $uid, array $f): array
    {
        $sql = 't.user_id = ?';
        $p = [$uid];
        if (!empty($f['from'])) { $sql .= ' AND t.txn_date >= ?'; $p[] = $f['from']; }
        if (!empty($f['to']))   { $sql .= ' AND t.txn_date < ?';  $p[] = $f['to']; }
        if (!empty($f['type'])) { $sql .= ' AND t.type = ?';      $p[] = $f['type']; }
        if (!empty($f['category_id'])) { $sql .= ' AND t.category_id = ?'; $p[] = (int)$f['category_id']; }
        return [$sql, $p];
    }

    public static function paginate(int $uid, array $filters, int $page, int $perPage): array
    {
        [$where, $params] = self::where($uid, $filters);
        $total = (int)Database::value("SELECT COUNT(*) FROM transactions t WHERE $where", $params);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $rows = Database::all(
            "SELECT t.*, c.name AS category_name FROM transactions t
               JOIN categories c ON c.id = t.category_id
              WHERE $where ORDER BY t.txn_date DESC, t.id DESC LIMIT $perPage OFFSET $offset", $params);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public static function recent(int $uid, int $limit = 5): array
    {
        $limit = max(1, $limit);
        return Database::all(
            "SELECT t.*, c.name AS category_name FROM transactions t JOIN categories c ON c.id = t.category_id
              WHERE t.user_id = ? ORDER BY t.txn_date DESC, t.id DESC LIMIT $limit", [$uid]);
    }

    /** @return array{income:int, expense:int} */
    public static function totals(int $uid, string $from, string $to): array
    {
        $rows = Database::all(
            'SELECT type, SUM(amount) AS s FROM transactions
              WHERE user_id = ? AND txn_date >= ? AND txn_date < ? GROUP BY type', [$uid, $from, $to]);
        $out = ['income' => 0, 'expense' => 0];
        foreach ($rows as $r) {
            $out[$r['type']] = (int)$r['s'];
        }
        return $out;
    }

    public static function expenseByCategory(int $uid, string $from, string $to): array
    {
        return Database::all(
            "SELECT c.name, SUM(t.amount) AS total FROM transactions t JOIN categories c ON c.id = t.category_id
              WHERE t.user_id = ? AND t.type = 'expense' AND t.txn_date >= ? AND t.txn_date < ?
              GROUP BY c.id, c.name ORDER BY total DESC", [$uid, $from, $to]);
    }

    /** مجموع ماهانه برای نمودار؛ کلید: YYYY-MM */
    public static function monthlySeries(int $uid, string $from, string $to): array
    {
        $rows = Database::all(
            'SELECT SUBSTR(CAST(txn_date AS CHAR), 1, 7) AS m, type, SUM(amount) AS s FROM transactions
              WHERE user_id = ? AND txn_date >= ? AND txn_date < ? GROUP BY m, type', [$uid, $from, $to]);
        $out = [];
        foreach ($rows as $r) {
            $out[$r['m']][$r['type']] = (int)$r['s'];
        }
        return $out;
    }
}
