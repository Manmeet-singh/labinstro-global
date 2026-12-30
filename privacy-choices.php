<?php
declare(strict_types=1);
require_once __DIR__.'/includes/functions.php';
start_web_session();
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

$ctx = va_context();
$allowed = va_identity() !== '';
$declined = ($_COOKIE['lg_visit'] ?? '') === 'no';
[$automated] = va_client(substr($_SERVER['HTTP_USER_AGENT'] ?? '',0,512));
$eligible = $ctx && !$automated;
$days = $ctx ? (int)$ctx['settings']['days'] : 0;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        http_response_code(403);
        $error = 'Your session could not be verified. Check that this site can save cookies, then reload this page.';
    } else {
        $choice = post('choice');
        if ($choice === 'off' || ($choice === 'on' && $eligible)) {
            // Set a preference only. The next catalogue view starts a visit.
            va_cookie($choice === 'on' ? (va_identity() ?: bin2hex(random_bytes(32))) : 'no', $days ?: -1);
            unset($_SESSION['va']);
            header('Location: /privacy-choices.php?check='.$choice,true,303);
            exit;
        }
        http_response_code(400);
        $error = 'This choice is unavailable.';
    }
}
if (!$error && ((get('check') === 'on' && !$allowed) || (get('check') === 'off' && ($allowed || ($days && !$declined))))) {
    $error = 'Your browser did not confirm the cookie change. Check your site permissions.';
}
$status = match (true) {
    va_privacy_signal() => 'Off. This browser sent a Do Not Track or Global Privacy Control signal. We respect that choice.',
    !$ctx => 'Visitor analytics is disabled or temporarily unavailable on this site.',
    (bool)$automated => 'This request was classified as automated. The visitor consent prompt is hidden.',
    $allowed => 'Allowed on this browser. Open a product to start or continue a visit.',
    $declined => 'Off. This browser previously declined analytics.',
    default => 'Off. This browser has no saved choice yet.',
};
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Choose whether Labinstro Global can use visitor analytics on this device.">
<title>Privacy choices | Labinstro Global</title>
<style>
body{margin:0;background:#f0f5f9;color:#092b46;font:17px/1.55 system-ui,sans-serif}
main{max-width:34rem;padding:clamp(18px,5vw,40px);background:white;margin:6vh auto;border-top:5px solid #07578d}
h1{font-size:1.7rem;line-height:1.2}
a{color:#07578d}form{display:flex;flex-wrap:wrap;gap:12px;margin:24px 0}
button{font:inherit;font-weight:600;border:2px solid #07578d;border-radius:6px;background:white;color:#07578d;padding:10px 16px;cursor:pointer}
[role=alert]{color:#98250e}
</style>
</head>
<body><main>
<b>LABINSTRO GLOBAL</b>
<h1>Visitor analytics</h1>
<p role="status"><?= e($status) ?></p>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if ($eligible): ?>
<p>With your permission, we use a <?= $days ?>-day cookie to understand catalogue use. We retain your encrypted IP, approximate location, network, device, browser, referring site, page activity and quote submission events for <?= $days ?> days.</p>
<p>You can change your choice here at any time. Stopping analytics stops future tracking in this browser.</p>
<?php endif; ?>
<?php if ($eligible || $allowed): ?>
<form method="post" action="/privacy-choices.php">
<?= csrf_field() ?>
<?php if ($eligible && !$allowed): ?>
<button name="choice" value="on">Allow analytics</button>
<?php endif; ?>
<button name="choice" value="off"><?= $allowed ? 'Stop visitor analytics' : 'Decline' ?></button>
</form>
<?php endif; ?>
<a href="/">Return to the catalogue</a>
</main></body></html>
