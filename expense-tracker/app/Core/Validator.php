<?php
declare(strict_types=1);
namespace App\Core;

/**
 * اعتبارسنجی قابل‌استفادهٔ مجدد.
 * قواعد: required, min:n, max:n (طول), int, min_val:n, max_val:n, email, in:a,b, date, same:field, password
 */
final class Validator
{
    /** @return array{0: array, 1: array} [دادهٔ تمیز، خطاها] */
    public static function validate(array $data, array $rules, array $labels = []): array
    {
        $clean = [];
        $errors = [];
        foreach ($rules as $field => $ruleList) {
            $value = trim((string)($data[$field] ?? ''));
            if (in_array('int', $ruleList, true)) {
                $value = self::normalizeNumber($value);
            }
            $clean[$field] = $value;
            $label = $labels[$field] ?? $field;

            if ($value === '') {
                if (in_array('required', $ruleList, true)) {
                    $errors[$field] = "$label الزامی است.";
                }
                continue;
            }
            foreach ($ruleList as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $msg = self::check($name, $arg, $value, $data, $label);
                if ($msg !== null) {
                    $errors[$field] = $msg;
                    break;
                }
            }
        }
        return [$clean, $errors];
    }

    private static function check(string $rule, ?string $arg, string $v, array $data, string $label): ?string
    {
        $len = (int)preg_match_all('/./su', $v);  // طول بر اساس نویسهٔ UTF-8
        switch ($rule) {
            case 'min':
                return $len < (int)$arg ? "$label باید حداقل $arg نویسه باشد." : null;
            case 'max':
                return $len > (int)$arg ? "$label نباید بیش از $arg نویسه باشد." : null;
            case 'int':
                return preg_match('/^\d{1,15}$/', $v) ? null : "$label باید یک عدد صحیح مثبت باشد.";
            case 'min_val':
                return (int)$v < (int)$arg ? "$label باید حداقل " . number_format((int)$arg) . ' باشد.' : null;
            case 'max_val':
                return (int)$v > (int)$arg ? "$label بیش از حد مجاز است." : null;
            case 'email':
                return filter_var($v, FILTER_VALIDATE_EMAIL) ? null : "$label معتبر نیست.";
            case 'in':
                return in_array($v, explode(',', (string)$arg), true) ? null : "$label معتبر نیست.";
            case 'date':
                $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
                return ($d && $d->format('Y-m-d') === $v) ? null : "$label معتبر نیست.";
            case 'same':
                return hash_equals((string)($data[$arg] ?? ''), $v) ? null : "$label با تکرار آن یکسان نیست.";
            case 'password':
                return (preg_match('/[A-Za-z]/', $v) && preg_match('/\d/', $v))
                    ? null : "$label باید حداقل یک حرف و یک عدد داشته باشد.";
        }
        return null;
    }

    /** ارقام فارسی/عربی را لاتین می‌کند و جداکنندهٔ هزارگان را حذف می‌کند */
    public static function normalizeNumber(string $v): string
    {
        return strtr($v, [
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            ','=>'','٬'=>'',' '=>'',
        ]);
    }
}
