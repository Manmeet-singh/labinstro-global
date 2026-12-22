<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
define('ROOT_PATH',sys_get_temp_dir().'/va-'.bin2hex(random_bytes(12)).'/site');
mkdir(ROOT_PATH,0700,true);
require_once dirname(__DIR__).'/includes/visitors.php';
require_once dirname(__DIR__).'/includes/visitor-reports.php';
function get(string $key,string $default=''): string { return $_GET[$key] ?? $default; }
function check(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
}
mkdir(VA_DIR,0700);
file_put_contents(VA_DIR.'/key', random_bytes(32));
try {
    foreach (['198.51.100.5','2001:db8::1'] as $ip) {
        $box = va_box($ip);
        check(va_open($box)===$ip && $box!==va_box($ip),'IP round trip and randomized nonce');
        $box[25] = chr(ord($box[25]) ^ 1);
        check(va_open($box)==='[unavailable]','Modified ciphertext rejected');
    }
    check(va_ip('::ffff:198.51.100.5')==='198.51.100.5','IPv4 mapping');
    check(va_hash(va_ip('2001:db8::1'))===va_hash(va_ip('2001:0db8::1')),'IPv6 lookup');
    check(va_client('Googlebot/2.1')[0]===1,'Bot classification');
    check(va_client('Mozilla/5.0 (iPad) Safari/605')===[0,'Tablet','Safari'],'Tablet');
    check(va_client('Mozilla/5.0 (Android Mobile) Chrome/110')===[0,'Mobile','Chrome'],'Mobile');
    $point = va_device_point(['lat'=>'30.37855','lon'=>'76.77541','accuracy'=>'42']);
    check($point === [30.38,76.78,0.9], 'Round coordinates and include rounding uncertainty');
    foreach ([['lat'=>91],['lon'=>-181],['lat'=>'1e400'],['accuracy'=>-1],['lat'=>[]]] as $bad) {
        check(va_device_point($bad+['lat'=>0,'lon'=>0,'accuracy'=>1]) === null, 'Invalid location rejected');
    }
    check(va_device_point([]) === null, 'Missing location rejected');
    check(va_geo('198.51.100.5','GeoLite2-City')===[],'Missing database');
    $_GET=['country'=>'ae','from'=>gmdate('Y-m-d'),'to'=>gmdate('Y-m-d')];
    $filter=va_filters(30);
    check($filter['args'][2]==='AE' && $filter['args'][1]-$filter['args'][0]===86400,'UTC reporting');
    $_GET += ['market'=>'international','humans'=>'1','history'=>'42'];
    $international = va_filters(30);
    check(str_contains($international['where'],"v.country <> 'IN'") &&
        str_contains($international['where'],'NOT ('.VA_COUNTRY_UNKNOWN.')') &&
        str_contains($international['where'],'v.bot=0') &&
        array_slice($international['args'],-2)===['AE',42], 'International report with country and history');
    $_GET=['market'=>'india'];
    check(str_contains(va_filters(30)['where'],"v.country='IN'"), 'India only');
    $_GET=['market'=>'unknown'];
    check(str_contains(va_filters(30)['where'],VA_COUNTRY_UNKNOWN), 'Unknown location');
    $_GET=['market'=>'invalid'];
    try { va_filters(30); throw new RuntimeException('Bad market accepted'); }
    catch (InvalidArgumentException $e) {}
    $_GET=['from'=>'2026-02-30'];
    try { va_filters(30); throw new RuntimeException('Bad date accepted'); }
    catch (InvalidArgumentException $e) {}
    echo "Visitor analytics checks passed\n";
} finally {
    unlink(VA_DIR.'/key');
    rmdir(VA_DIR);
    rmdir(ROOT_PATH);
    rmdir(dirname(ROOT_PATH));
}
