<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\View;

/** escape برای HTML (متن و attribute) — در همهٔ view ها برای داده‌های کاربر الزامی است */
function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return Request::basePath() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function csrf_field(): string
{
    return Csrf::field();
}

function money(int|string $amount): string
{
    return number_format((int)$amount) . ' ' . Config::get('app.currency');
}

function partial(string $name, array $data = []): void
{
    echo View::partial('partials/' . $name, $data);
}

function old(array $source, string $key, string $default = ''): string
{
    return isset($source[$key]) && is_string($source[$key]) ? $source[$key] : $default;
}

/**
 * کلاس‌های Tailwind قابل‌استفادهٔ مجدد (بدون هیچ CSS دستی).
 * برای تغییر ظاهر دکمه‌ها/فیلدها فقط همین‌جا را عوض کنید.
 */
function ui(string $name): string
{
    static $map = [
        'btn'         => 'inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-offset-2',
        'btn-primary' => 'inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2',
        'btn-ghost'   => 'inline-flex items-center justify-center rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-300',
        'input'       => 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500',
        'label'       => 'mb-1 block text-sm font-medium text-slate-700',
        'error-text'  => 'mt-1 text-xs text-rose-600',
        'card'        => 'rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200',
    ];
    return $map[$name] ?? '';
}
