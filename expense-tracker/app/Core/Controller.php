<?php
declare(strict_types=1);
namespace App\Core;

/** کلاس پایهٔ کنترلرها: رندر view، ریدایرکت، خطاها */
abstract class Controller
{
    private const ERRORS = [
        403 => 'دسترسی مجاز نیست.',
        404 => 'صفحهٔ موردنظر پیدا نشد.',
        405 => 'روش درخواست مجاز نیست.',
        419 => 'اعتبار فرم تمام شده یا نامعتبر است (CSRF). صفحه را دوباره باز کنید.',
        429 => 'تعداد درخواست‌ها زیاد است؛ کمی بعد دوباره تلاش کنید.',
        500 => 'خطای داخلی سرور.',
    ];

    protected function view(string $view, array $data = [], int $status = 200): never
    {
        http_response_code($status);
        echo View::render($view, $data);
        exit;
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path), true, 303);
        exit;
    }

    public static function abort(int $code): never
    {
        http_response_code($code);
        if ($code === 405) {
            header('Allow: GET, POST');
        }
        echo View::render('errors/error', [
            'code' => $code,
            'message' => self::ERRORS[$code] ?? 'خطا',
            'title' => 'خطا ' . $code,
        ]);
        exit;
    }
}
