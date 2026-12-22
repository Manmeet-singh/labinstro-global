<?php
declare(strict_types=1);

const INDEXNOW_KEY = '073e79f569054d838d2c27c69e68826a';

function indexnow_product_url(int $id): ?string
{
    try {
        $row = db_one("SELECT slug FROM products WHERE id=? AND is_active=1 AND robots LIKE 'index%'", [$id]);
        if (!$row || !$row['slug']) return null;
        return 'https://www.labinstroglobal.com/product/'.rawurlencode(public_product_slug($row['slug'])).'/';
    } catch (Throwable $e) {
        error_log('IndexNow product lookup failed for '.$id);
        return null;
    }
}

// Wait for bulk transactions to finish and retain only the first public URL per product.
function indexnow_queue(int $id, ?string $before): void
{
    static $changes = [];
    if (!$changes) {
        register_shutdown_function(static function () use (&$changes) {
            try {
                if (db()->inTransaction()) return;
                if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
                $urls = [];
                foreach ($changes as $id => $previous) {
                    foreach ([$previous, indexnow_product_url($id)] as $url) {
                        if ($url !== null) $urls[$url] = true;
                    }
                }
                if ($urls) indexnow_submit(array_keys($urls));
            } catch (Throwable $e) {
                error_log('IndexNow notification failed');
            }
        });
    }
    if (!array_key_exists($id, $changes)) $changes[$id] = $before;
}

function indexnow_submit(array $urls): void
{
    $payload = json_encode([
        'host' => 'www.labinstroglobal.com',
        'key' => INDEXNOW_KEY,
        'urlList' => $urls,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    $endpoint = 'https://api.indexnow.org/indexnow';
    $headers = ['Content-Type: application/json; charset=utf-8'];
    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 5,
        ]);
        $ok = curl_exec($ch) !== false;
        $status = $ok ? (int)curl_getinfo($ch, CURLINFO_HTTP_CODE) : 0;
    } else {
        $context = stream_context_create(['http' => [
            'method'=>'POST', 'header'=>$headers, 'content'=>$payload,
            'timeout'=>5, 'follow_location'=>0, 'ignore_errors'=>true,
        ]]);
        @file_get_contents($endpoint, false, $context);
        $status = (int)(explode(' ', $http_response_header[0] ?? '')[1] ?? 0);
    }
    $result = match ($status) {
        200 => 'Received',
        202 => 'Received, verification pending',
        0 => 'Connection failed',
        default => 'Submission failed',
    };
    save_setting('indexnow_last_result', gmdate('Y-m-d H:i').' UTC · '.count($urls).' URL(s) · '.$result.' (HTTP '.$status.')');
    if (!in_array($status, [200, 202], true)) error_log('IndexNow submission failed, HTTP '.$status);
}
