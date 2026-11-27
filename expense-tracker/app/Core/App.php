<?php
declare(strict_types=1);
namespace App\Core;

final class App
{
    public static function run(): void
    {
        $debug = (bool)Config::get('app.debug');
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');   // در محیط واقعی خطا به کاربر نشان داده نمی‌شود
        ini_set('log_errors', '1');
        ini_set('error_log', BASE_PATH . '/storage/logs/app.log');
        date_default_timezone_set((string)Config::get('app.timezone'));

        set_exception_handler(static function (\Throwable $e) use ($debug): void {
            error_log((string)$e);
            if (!headers_sent()) {
                http_response_code(500);
            }
            try {
                echo View::render('errors/error', [
                    'code' => 500, 'title' => 'خطا ۵۰۰',
                    'message' => $debug ? $e->getMessage() : 'خطای داخلی سرور.',
                ]);
            } catch (\Throwable) {
                echo 'Internal Server Error';
            }
        });

        self::securityHeaders();
        Session::start();

        $router = new Router();
        require BASE_PATH . '/config/routes.php';
        $router->dispatch(Request::method(), Request::path());
    }

    private static function securityHeaders(): void
    {
        header_remove('X-Powered-By');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
            . "img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; "
            . "base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cache-Control: no-store');   // صفحه‌های شخصی در cache مرورگر نمانند
        if (Request::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
