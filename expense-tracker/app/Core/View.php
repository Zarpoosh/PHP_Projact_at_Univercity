<?php
declare(strict_types=1);
namespace App\Core;

final class View
{
    /** رندر یک view داخل layout. داده‌ها فقط در دامنهٔ همان view در دسترس‌اند. */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $content = self::partial($view, $data);
        if ($layout === null) {
            return $content;
        }
        return self::partial($layout, $data + ['content' => $content]);
    }

    public static function partial(string $view, array $data = []): string
    {
        $file = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $view");
        }
        return (static function () use ($file, $data): string {
            extract($data, EXTR_SKIP);
            ob_start();
            require $file;
            return (string)ob_get_clean();
        })();
    }
}
