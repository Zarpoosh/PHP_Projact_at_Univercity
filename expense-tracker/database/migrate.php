<?php
declare(strict_types=1);

// ساخت جدول‌ها:  php database/migrate.php
// (برای MySQL: ابتدا دیتابیس را بسازید و DB_DRIVER=mysql و DB_* را تنظیم کنید)
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Config.php';
require BASE_PATH . '/app/Core/Database.php';

use App\Core\{Config, Database};

$driver = Config::get('db.driver');
if ($driver === 'sqlite') {
    $dir = dirname((string)Config::get('db.sqlite_path'));
    is_dir($dir) || mkdir($dir, 0700, true);
}
$sql = file_get_contents(__DIR__ . "/schema.$driver.sql");
foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
    Database::pdo()->exec($statement);
}
if ($driver === 'sqlite') {
    @chmod((string)Config::get('db.sqlite_path'), 0600);
}
echo "OK: tables created ($driver)\n";
