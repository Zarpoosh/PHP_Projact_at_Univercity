<?php
declare(strict_types=1);

// تنها نقطهٔ ورود برنامه (document root باید پوشهٔ public باشد)
define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
require BASE_PATH . '/app/helpers.php';

App\Core\App::run();
