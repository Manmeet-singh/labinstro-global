<?php
declare(strict_types=1);
require_once __DIR__.'/visitor-store.php';

function va_privacy_signal(): bool
{
    return ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1' || ($_SERVER['HTTP_DNT'] ?? '') === '1';
}

function va_context(): ?array
{
    static $checked = false, $context = null;
    if ($checked) return $context;
    $checked = true;
    if (!is_file(VA_DIR.'/key') || PHP_SAPI === 'cli') return null;
    try {
        $settings = va_settings();
        va_purge($settings);
        if (!$settings['enabled']) return null;
        $ip = va_ip($_SERVER['REMOTE_ADDR'] ?? '');
        $hash = va_hash($ip);
        $geo = va_geo($ip,'GeoLite2-City');
        $cc = $geo['country']['iso_code'] ?? '';
        if (db_one('SELECT id FROM va_blocks WHERE rule_key IN (?,?) LIMIT 1',[$hash,$cc])) {
            http_response_code(403);
            header('Cache-Control: private, no-store');
            exit('Access denied.');
        }
        if (va_privacy_signal()) return null;
        return $context = compact('ip','hash','geo','cc','settings');
    } catch (Throwable $e) {
        error_log('Visitor analytics unavailable');
        return null;
    }
}

function va_client(string $ua): array
{
    $bot = !$ua || preg_match('~bot|crawler|spider|slurp|headless|curl/|wget/|python-|preview|facebookexternalhit~i',$ua);
    $device = match(true) {
        (bool)preg_match('~iPad|Tablet|Android(?!.*Mobile)~i',$ua) => 'Tablet',
        (bool)preg_match('~Mobile|Android|iPhone~i',$ua) => 'Mobile',
        default => 'Desktop',
    };
    $browser = 'Other';
    foreach (['Edge'=>'Edg','Opera'=>'OPR','Firefox'=>'Firefox|FxiOS','Chrome'=>'Chrome|CriOS','Safari'=>'Safari'] as $name=>$pattern) {
        if (preg_match("~($pattern)/~i",$ua)) { $browser=$name; break; }
    }
    return [(int)$bot,$device,$browser];
}

function va_cookie(string $value, int $days): void
{
    setcookie('lg_visit',$value,['path'=>'/','httponly'=>true,'samesite'=>'Lax',
        'secure'=>str_starts_with(SITE_URL,'https://'),'expires'=>time()+86400*$days]);
}

function va_record(array $ctx, array $view, string $identity, ?int $rfq=null): int
{
    $now = time();
    $visitor = va_hash('visitor:'.$identity);
    $previous = db_one('SELECT visit_start,seen,repeat_visit,source FROM va_events WHERE visitor=? ORDER BY started DESC,id DESC LIMIT 1',[$visitor]);
    $resume = $previous && $now-(int)$previous['seen'] < 1800;
    $returning = $resume ? (int)$previous['repeat_visit'] : (int)(bool)$previous;
    $geo = $ctx['geo'];
    $ip = $ctx['ip'];
    $isp = va_geo($ip,'GeoIP2-ISP')['isp'] ?? '';
    $network = va_geo($ip,'GeoLite2-ASN')['autonomous_system_organization'] ?? '';
    db_exec('INSERT INTO va_events
        (visitor,ip_key,ip_box,visit_start,started,seen,country,region,city,isp,network,device,browser,source,page,product_id,rfq_id,bot,repeat_visit)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[
        $visitor,$ctx['hash'],va_box($ip),$resume ? $previous['visit_start'] : $now,$now,$now,$ctx['cc'],
        mb_substr($geo['subdivisions'][0]['names']['en'] ?? '',0,100),
        mb_substr($geo['city']['names']['en'] ?? '',0,100),mb_substr($isp,0,150),mb_substr($network,0,150),
        $view['device'],$view['browser'],$resume ? $previous['source'] : $view['source'],
        $view['page'],$view['product'],$rfq,$view['bot'],$returning
    ]);
    return (int)db_insert_id();
}

function va_identity(): string
{
    $id = $_COOKIE['lg_visit'] ?? '';
    return is_string($id) && preg_match('/^[a-f0-9]{64}$/D',$id) ? $id : '';
}

function va_track(?int $product=null, ?int $rfq=null): void
{
    try {
        $ctx = va_context();
        if (!$ctx || (!$rfq && ($_SERVER['REQUEST_METHOD'] !== 'GET' || http_response_code() >= 400))) return;
        // The HTML contains a session-bound token and a browser-specific choice.
        if (!$rfq && !headers_sent()) header('Cache-Control: private, no-store');
        [$bot,$device,$browser] = va_client(substr($_SERVER['HTTP_USER_AGENT'] ?? '',0,512));
        $host = strtolower((string)parse_url($_SERVER['HTTP_REFERER'] ?? '',PHP_URL_HOST));
        $source = $host && $host !== parse_url(SITE_URL,PHP_URL_HOST) && preg_match('/^[a-z0-9.-]{1,200}$/D',$host) ? $host : 'Direct / internal';
        $page = mb_substr(explode('?',$_SERVER['REQUEST_URI'])[0],0,240);
        $view = compact('product','bot','device','browser','source','page');
        if (($_COOKIE['lg_visit'] ?? '') === 'no') return;
        if ($bot) {
            va_record($ctx,$view,'bot:'.$ctx['hash'],$rfq);
            return;
        }
        $identity = va_identity();
        if ($rfq) {
            if ($identity) va_record($ctx,$view,$identity,$rfq);
            return;
        }
        $id = $identity ? va_record($ctx,$view,$identity) : 0;
        $token = bin2hex(random_bytes(20));
        $_SESSION['va'][$token] = [$id,$view,time()];
        $_SESSION['va'] = array_slice($_SESSION['va'],-12,null,true);
        $GLOBALS['va_widget'] = [$token,$id,(int)$ctx['settings']['days']];
    } catch (Throwable $e) {
        error_log('Visitor event skipped');
    }
}
