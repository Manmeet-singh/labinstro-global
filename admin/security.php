<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/auth.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
if (!admin_logged_in()) redirect(SITE_URL.'/admin/login.php?security=1');
$id = (int)$_SESSION['admin_id'];
$admin = db_one('SELECT * FROM admins WHERE id=? AND is_active=1',[$id]);
$enabled = factor_version($id) !== '';
$message = '';
$codes = [];
$purpose = $enabled ? "disable email verification" : "enable email verification";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post('action');
    if ($action === 'send') {
        $sent = security_attempt(function() use ($admin,$purpose) {
            if (!password_verify(post('password'),$admin['password_hash'])) return security_failure($admin);
            return send_factor($admin,$purpose);
        });
        $message = $sent ? 'Check your registered inbox and spam folder. The code expires in 10 minutes.' :
            'Check your password and email setup. Wait at least a minute before retrying.';
    } elseif ($action === 'confirm') {
        $ok = security_attempt(function() use ($admin,$purpose,$enabled,$id,&$codes) {
            if (!check_factor($admin,$purpose,post('code'))) return security_failure($admin);
            if ($enabled) {
                db_exec('DELETE FROM admin_email_factor WHERE account_id=?',[$id]);
            } else {
                $hashes = [];
                for ($i=0;$i<6;$i++) {
                    $codes[] = bin2hex(random_bytes(12));
                    $hashes[] = hash('sha256',end($codes));
                }
                db_exec('INSERT INTO admin_email_factor(account_id,version,backups) VALUES(?,?,?)',
                    [$id,bin2hex(random_bytes(16)),json_encode($hashes)]);
            }
            $_SESSION['login_version'] = login_version($admin);
            security_event($id,$enabled?'2FA disabled':'2FA enabled');
            return true;
        });
        if ($ok) $enabled = !$enabled;
        $message = $ok ? 'Security settings updated.' : 'Invalid or expired code. Settings unchanged.';
    }
    if (http_response_code() === 429) $message = 'Too many attempts. Wait 15 minutes.';
}
$events = db_all("SELECT happened,event_name,addr FROM admin_events WHERE ".($admin['role']==='superadmin'?'1=1':'account_id=?').
    " AND happened > UTC_TIMESTAMP() - INTERVAL 30 DAY ORDER BY id DESC LIMIT 50",$admin['role']==='superadmin'?[]:[$id]);
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Account security | Labinstro Global</title>
<style>
body{margin:auto;padding:28px 16px;max-width:780px;color:#092e4c;background:#f3f7fb;font:16px/1.5 system-ui}
section{background:white;border:1px solid #dae4ea;padding:20px;border-radius:12px;margin:16px 0;overflow:auto}
a{color:#075398}button,input{padding:12px;border:1px solid #789;border-radius:6px;font:inherit;max-width:100%;box-sizing:border-box;margin:5px 0}
button{background:#075392;color:white;cursor:pointer}table{width:100%;text-align:left;border-collapse:collapse}
td,th{border-bottom:1px solid #dee6ee;padding:10px 6px}code{display:block}aside{background:#fff5d9;padding:12px}
</style>
<main><a href="dashboard.php">← Dashboard</a><h1>Account security</h1>
<?php if ($message): ?><p role="status"><?= e($message) ?></p><?php endif; ?>
<?php if ($codes): ?><aside><b>Save these six backup codes now in your password manager.</b>
<p>Each works once after your password. These codes will not be shown again.</p>
<?php foreach ($codes as $code): ?><code><?= e($code) ?></code><?php endforeach; ?></aside><?php endif; ?>
<section><h2>Email verification · <?= $enabled?'On':'Off' ?></h2>
<p>To turn verification <?= $enabled?'off':'on' ?>, confirm your password and the code sent to your registered address.
Your setting stays unchanged until you confirm.</p>
<form method="post"><?= csrf_field() ?>
<label>Current password<br><input type="password" name="password" autocomplete="current-password" required></label>
<button name="action" value="send">Send email code</button></form>
<?php if (isset($_SESSION['challenge']) && $_SESSION['challenge']['purpose']===$purpose): ?>
<form method="post"><?= csrf_field() ?>
<label>Email code<br><input name="code" inputmode="numeric" autocomplete="one-time-code" required></label>
<button name="action" value="confirm"><?= $enabled?'Disable':'Enable' ?> verification</button></form>
<?php endif; ?></section>
<section><h2>Login history</h2><p>Latest 50 events in the past 30 days · UTC. Submitted emails may still be in transit.</p>
<table><thead><tr><th>Time</th><th>Event</th><th>IP address</th></tr></thead><tbody>
<?php foreach ($events as $event): ?><tr><td><?= e($event['happened']) ?></td><td><?= e($event['event_name']) ?></td><td><?= e($event['addr']) ?></td></tr><?php endforeach; ?>
</tbody></table></section></main></html>
