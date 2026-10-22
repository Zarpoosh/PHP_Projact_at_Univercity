<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
set_time_limit(0);

const OUTPUT_FILE = __DIR__ . '/output.txt';

// ---------- یک درخواست یکسان برای همه دامنه‌ها ----------
function checkSite(string $url): array
{
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }

    $headers = [];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'GET',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_USERAGENT      => 'SiteComparator/1.0 (cURL)',
        CURLOPT_ENCODING       => '',
        CURLOPT_HTTPHEADER     => ['Accept: text/html,*/*;q=0.8'],
        CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$headers): int {
            if (str_starts_with($line, 'HTTP/')) {
                $headers = [];              // فقط هدرهای پاسخ نهایی
            } elseif (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $headers[strtolower(trim($k))] = trim($v);
            }
            return strlen($line);
        },
    ]);

    $body  = curl_exec($ch);
    $error = curl_error($ch);
    $info  = curl_getinfo($ch);
    curl_close($ch);

    if ($body === false) {
        return ['url' => $url, 'ok' => false, 'error' => $error ?: 'Unknown error'];
    }

    return [
        'url'          => $url,
        'ok'           => true,
        'status'       => (int) $info['http_code'],
        'redirects'    => (int) $info['redirect_count'],
        'final_url'    => $info['url'],
        'ip'           => $info['primary_ip'],
        'http_version' => match ($info['http_version']) {
            CURL_HTTP_VERSION_1_0 => '1.0',
            CURL_HTTP_VERSION_1_1 => '1.1',
            CURL_HTTP_VERSION_2_0 => '2',
            default               => '?',
        },
        'connect_ms'   => (int) round($info['connect_time'] * 1000),
        'ttfb_ms'      => (int) round($info['starttransfer_time'] * 1000),
        'total_ms'     => (int) round($info['total_time'] * 1000),
        'size_bytes'   => strlen($body),
        'content_type' => $headers['content-type'] ?? '-',
        'server'       => $headers['server'] ?? '-',
        'headers_count'=> count($headers),
    ];
}

// ---------- توابع کمکی ----------
function host(string $url): string
{
    return parse_url($url, PHP_URL_HOST) ?: $url;
}

function kb(int|float $bytes): string
{
    return number_format($bytes / 1024, 1) . ' KB';
}

/** فقط همین موارد برای هر دامنه نمایش داده می‌شه */
function formatItem(array $r): string
{
    if (!$r['ok']) {
        return "    ERROR: {$r['error']}";
    }
    return implode("\n", [
        sprintf('    Status        : %d (redirects: %d)', $r['status'], $r['redirects']),
        "    Final URL     : {$r['final_url']}",
        "    IP / HTTP     : {$r['ip']} / HTTP {$r['http_version']}",
        sprintf('    Connect time  : %d ms', $r['connect_ms']),
        sprintf('    First byte    : %d ms', $r['ttfb_ms']),
        sprintf('    Total time    : %d ms', $r['total_ms']),
        sprintf('    Body size     : %s (%d bytes)', kb($r['size_bytes']), $r['size_bytes']),
        "    Content-Type  : {$r['content_type']}",
        "    Server        : {$r['server']}",
        "    Header count  : {$r['headers_count']}",
    ]);
}

function formatComparison(array $results): string
{
    $out  = sprintf("%-22s %-7s %-10s %-10s %-10s\n", 'Site', 'Status', 'Time(ms)', 'TTFB(ms)', 'Size');
    $out .= str_repeat('-', 64) . "\n";
    foreach ($results as $r) {
        $out .= $r['ok']
            ? sprintf("%-22s %-7d %-10d %-10d %-10s\n", host($r['url']), $r['status'], $r['total_ms'], $r['ttfb_ms'], kb($r['size_bytes']))
            : sprintf("%-22s %s\n", host($r['url']), 'FAILED');
    }
    return rtrim($out);
}

function formatSummary(array $results): string
{
    $ok = array_values(array_filter($results, fn ($r) => $r['ok']));
    if (!$ok) {
        return 'No successful requests.';
    }

    $byTime = $ok;
    usort($byTime, fn ($a, $b) => $a['total_ms'] <=> $b['total_ms']);
    $bySize = $ok;
    usort($bySize, fn ($a, $b) => $a['size_bytes'] <=> $b['size_bytes']);
    $fast = $byTime[0];
    $slow = end($byTime);
    $min  = $bySize[0];
    $max  = end($bySize);

    $out  = sprintf("Successful requests : %d / %d\n", count($ok), count($results));
    $out .= sprintf("Fastest             : %s (%d ms)\n", host($fast['url']), $fast['total_ms']);
    $out .= sprintf("Slowest             : %s (%d ms)\n", host($slow['url']), $slow['total_ms']);
    $out .= sprintf("Smallest response   : %s (%s)\n", host($min['url']), kb($min['size_bytes']));
    $out .= sprintf("Largest response    : %s (%s)\n", host($max['url']), kb($max['size_bytes']));
    $out .= sprintf("Average time        : %d ms\n", round(array_sum(array_column($ok, 'total_ms')) / count($ok)));
    $out .= sprintf("Average size        : %s\n", kb(array_sum(array_column($ok, 'size_bytes')) / count($ok)));
    $out .= "\nSpeed ranking:\n";
    foreach ($byTime as $i => $r) {
        $out .= sprintf("  %d. %-20s %d ms\n", $i + 1, host($r['url']), $r['total_ms']);
    }
    return rtrim($out);
}

// ---------- بخش اصلی ----------
$input   = $_POST['domains'] ?? '';
$domains = array_values(array_unique(preg_split('/[\s,،]+/', $input, -1, PREG_SPLIT_NO_EMPTY)));

$results = array_map('checkSite', $domains);

$items = [];
foreach ($results as $i => $r) {
    $items[] = ['url' => $r['url'], 'text' => formatItem($r)];
}

$comparison = $results ? formatComparison($results) : '';
$summary    = $results ? formatSummary($results) : '';

// گزارش کامل برای فایل TXT
$line   = str_repeat('=', 64) . "\n";
$report = $line . "  Site comparison report (identical cURL request: GET)\n"
        . '  Date: ' . date('Y-m-d H:i:s') . "\n" . $line . "\n";
foreach ($items as $i => $it) {
    $report .= sprintf("[%d] %s\n%s\n\n", $i + 1, $it['url'], $it['text']);
}
$report .= $line . "  Comparison table\n" . $line . $comparison . "\n\n"
         . $line . "  Summary\n" . $line . $summary . "\n";

if ($results) {
    file_put_contents(OUTPUT_FILE, $report);   // کنار check.php ذخیره می‌شه
}

echo json_encode([
    'items'      => $items,
    'comparison' => $comparison,
    'summary'    => $summary,
    'report'     => $report,
], JSON_UNESCAPED_UNICODE);