<?php
declare(strict_types=1);

const VA_DIR = ROOT_PATH . '/../.labinstro-visitors';

function va_key(): string
{
    static $key;
    if (isset($key) && is_string($key) && strlen($key) === 32) return $key;
    if (!function_exists('sodium_crypto_secretbox')) throw new RuntimeException('Sodium required');
    $key = @file_get_contents(VA_DIR.'/key');
    if ($key === false || strlen($key) !== 32) throw new RuntimeException('Invalid analytics key');
    return $key;
}

function va_install(): void
{
    if (!function_exists('sodium_crypto_secretbox')) throw new RuntimeException('Sodium required');
    if (is_link(VA_DIR) || is_link(VA_DIR.'/key')) throw new RuntimeException('Invalid private path');
    if (!is_dir(VA_DIR) && !mkdir(VA_DIR,0700)) throw new RuntimeException('Private directory required');
    db_exec("CREATE TABLE IF NOT EXISTS va_settings (
        id TINYINT PRIMARY KEY, fingerprint CHAR(64) NOT NULL, days SMALLINT UNSIGNED NOT NULL,
        enabled TINYINT NOT NULL DEFAULT 0, cleanup BIGINT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB");
    if (!is_file(VA_DIR.'/key') && !db_one('SELECT id FROM va_settings WHERE id=1')) {
        $file = fopen(VA_DIR.'/key','xb');
        if (!$file) throw new RuntimeException('Key creation failed');
        chmod(VA_DIR.'/key',0600);
        fwrite($file, random_bytes(32));
        fclose($file);
    }
    $key = va_key();
    db_exec("CREATE TABLE IF NOT EXISTS va_blocks (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, rule_key VARCHAR(64) UNIQUE NOT NULL,
        ip_box VARBINARY(96), created BIGINT NOT NULL
    ) ENGINE=InnoDB");
    db_exec("CREATE TABLE IF NOT EXISTS va_events (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        visitor CHAR(64) CHARACTER SET ascii NOT NULL, ip_key CHAR(64) CHARACTER SET ascii NOT NULL,
        ip_box VARBINARY(96) NOT NULL, visit_start BIGINT NOT NULL, started BIGINT NOT NULL, seen BIGINT NOT NULL,
        country CHAR(2) NOT NULL, region VARCHAR(100) NOT NULL, city VARCHAR(100) NOT NULL,
        isp VARCHAR(150) NOT NULL, network VARCHAR(150) NOT NULL,
        device VARCHAR(15) NOT NULL, browser VARCHAR(20) NOT NULL, source VARCHAR(200) NOT NULL,
        page VARCHAR(240) NOT NULL, product_id BIGINT UNSIGNED, rfq_id BIGINT UNSIGNED UNIQUE,
        bot TINYINT NOT NULL, repeat_visit TINYINT NOT NULL,
        INDEX(started,id), INDEX(seen), INDEX(visitor,started,id), INDEX(ip_key,started), INDEX(country,started)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    db_exec('INSERT INTO va_settings(id,fingerprint,days) VALUES(1,?,30) ON DUPLICATE KEY UPDATE id=id',[hash('sha256',$key)]);
}

function va_settings(): array
{
    $key = va_key();
    $row = db_one('SELECT * FROM va_settings WHERE id=1');
    if (!$row || !hash_equals($row['fingerprint'],hash('sha256',$key))) throw new RuntimeException('Restore analytics key');
    return $row;
}

function va_purge(array $settings, bool $force=false): void
{
    $now = time();
    if (!$force && ($settings['cleanup'] > $now ||
        !db_exec('UPDATE va_settings SET cleanup=? WHERE id=1 AND cleanup<=?',[$now+3600,$now]))) return;
    do {
        $count = db_exec('DELETE FROM va_events WHERE started < ? ORDER BY started LIMIT 500',
            [$now-86400*(int)$settings['days']]);
    } while ($force && $count === 500);
    if ($count === 500) db_exec('UPDATE va_settings SET cleanup=0 WHERE id=1');
}

function va_ip(string $ip): string
{
    $packed = @inet_pton($ip);
    if (!$packed) throw new InvalidArgumentException('Enter a valid IPv4 or IPv6 address.');
    if (strlen($packed) === 16 && substr($packed,0,12) === str_repeat("\0",10)."\xff\xff") $packed = substr($packed,12);
    return inet_ntop($packed);
}

function va_hash(string $value): string
{
    return hash_hmac('sha256',$value,va_key());
}

function va_box(string $ip): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return $nonce.sodium_crypto_secretbox($ip,$nonce,va_key());
}

function va_open(string $box): string
{
    return sodium_crypto_secretbox_open(substr($box,24),substr($box,0,24),va_key()) ?: '[unavailable]';
}

// MaxMind DB Reader PHP 1.13.1, Apache 2.0. Files flattened for cPanel.
function va_geo(string $ip, string $edition): array
{
    static $readers = [];
    $file = VA_DIR.'/'.$edition.'.mmdb';
    if (!is_readable($file)) return [];
    try {
        if (!class_exists(MaxMind\Db\Reader::class)) {
            foreach (['InvalidDatabaseException','Util','Metadata','Decoder','Reader'] as $class) {
                require_once __DIR__.'/mm-'.$class.'.php';
            }
        }
        $reader = $readers[$edition] ??= new MaxMind\Db\Reader($file);
        return $reader->get($ip) ?? [];
    } catch (Throwable $e) {
        return [];
    }
}
