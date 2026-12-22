<?php
declare(strict_types=1);
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/includes/visitors.php';
header('Cache-Control: private, no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
start_web_session();
try {
    $ctx = va_context();
    $token = post('token');
    $entry = $_SESSION['va'][$token] ?? null;
    if (!$ctx || !$entry) { http_response_code(403); exit; }
    [$id,$view,$last] = $entry;
    $days = (int)$ctx['settings']['days'];
    $action = post('action');
    if ($action === 'decline') {
        va_cookie('no',$days);
        unset($_SESSION['va']);
    } elseif ($action === 'allow' && !$id && time()-$last < 1800) {
        $identity = va_identity() ?: bin2hex(random_bytes(32));
        $id = va_record($ctx,$view,$identity);
        va_cookie($identity,$days);
        $_SESSION['va'][$token] = [$id,$view,time()];
    } elseif ($action === 'location' && $id && va_identity() && time()-$last <= 1800) {
        require_once __DIR__.'/includes/visitor-location.php';
        $point = va_device_point($_POST);
        if (!$point) { http_response_code(422); exit; }
        va_save_device($id,va_identity(),$point);
    } elseif ($action === 'pulse' && $id && va_identity() && time()-$last >= 20 && time()-$last <= 100) {
        db_exec('UPDATE va_events SET seen=? WHERE id=? AND visitor=?',[time(),$id,va_hash('visitor:'.va_identity())]);
        $_SESSION['va'][$token][2] = time();
    } else { http_response_code(409); exit; }
    http_response_code(204);
} catch (Throwable $e) {
    http_response_code(503);
}
