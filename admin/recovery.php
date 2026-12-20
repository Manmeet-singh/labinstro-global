<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/auth.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

function requestReset(string $email): void
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return;
    db()->exec('CREATE TABLE IF NOT EXISTS admin_recovery (
        admin_id INT UNSIGNED PRIMARY KEY, digest CHAR(64) NOT NULL UNIQUE,
        identity_digest CHAR(64) NOT NULL, sent_at DATETIME NOT NULL
    ) ENGINE=InnoDB');
    db()->beginTransaction();
    $admin = db_one('SELECT id,email,password_hash FROM admins WHERE email=? AND is_active=1 FOR UPDATE', [$email]);
    if (!$admin || !filter_var($admin['email'], FILTER_VALIDATE_EMAIL)
        || db_one('SELECT 1 FROM admin_recovery WHERE admin_id=? AND sent_at > UTC_TIMESTAMP() - INTERVAL 5 MINUTE', [$admin['id']])) {
        db()->rollBack();
        return;
    }
    $token = bin2hex(random_bytes(32));
    $digest = hash('sha256', $token);
    $identity = hash('sha256', $admin['email']."\0".$admin['password_hash']);
    db_exec('REPLACE INTO admin_recovery (admin_id,digest,identity_digest,sent_at) VALUES (?,?,?,UTC_TIMESTAMP())',
        [$admin['id'], $digest, $identity]);
    db()->commit();
    // Keep the secret out of access logs and HTTP referrers.
    $url = 'https://www.labinstroglobal.com/admin/recovery.php?reset=1#'.$token;
    $body = "Open this link within 20 minutes to choose a new Labinstro admin password.\r\n\r\n$url\r\n\r\nIf you did not request this, ignore this email. Never forward this link.";
    if (!function_exists('mail') || !@mail($admin['email'], 'Reset your Labinstro admin password', $body,
        "From: Labinstro Global <no-reply@labinstroglobal.com>\r\nContent-Type: text/plain; charset=UTF-8")) {
        db_exec('DELETE FROM admin_recovery WHERE digest=?', [$digest]);
        error_log('Labinstro recovery mail unavailable');
    }
}

function redeemReset(string $token, string $password): bool
{
    if (!preg_match('/^[a-f0-9]{64}$/D', $token)) return false;
    $digest = hash('sha256', $token);
    db()->beginTransaction();
    $row = db_one('SELECT a.id,a.email,a.password_hash,r.identity_digest FROM admins a
        JOIN admin_recovery r ON r.admin_id=a.id WHERE r.digest=? AND a.is_active=1
        AND r.sent_at > UTC_TIMESTAMP() - INTERVAL 20 MINUTE FOR UPDATE', [$digest]);
    if (!$row || !hash_equals($row['identity_digest'], hash('sha256', $row['email']."\0".$row['password_hash']))) {
        db()->rollBack();
        return false;
    }
    db_exec('UPDATE admins SET password_hash=? WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    db_exec('DELETE FROM admin_recovery WHERE admin_id=?', [$row['id']]);
    db()->commit();
    return true;
}

$reset = isset($_GET['reset']);
$message = '';
$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        if (!$reset) {
            $message = 'If this email belongs to an active admin, check your inbox and spam folder. Links expire in 20 minutes. Wait 5 minutes before requesting another.';
            $done = true;
            requestReset(post('email'));
        } else {
            $pw = (string)($_POST['password'] ?? '');
            if ($pw !== ($_POST['confirm'] ?? '') || $pw !== trim($pw) || str_contains($pw, "\0") || mb_strlen($pw)<15 || strlen($pw)>72) {
                $message = 'Enter the same password twice. Use at least 15 characters, at most 72 bytes and no spaces at either end.';
            } else {
                $done = true;
                $message = redeemReset(post('token'), $pw) ? 'Password updated. Sign in with your new password.' : 'Link invalid or expired. Request a new link.';
            }
        }
    } catch (Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('Labinstro recovery failed: '.$ex->getCode());
        $message = 'Recovery unavailable. Please try again later.';
    }
}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin recovery | Labinstro Global</title>
<style>body{background:#062948;color:#062948;font:17px/1.5 system-ui;margin:0}main{max-width:420px;margin:8vh auto;background:white;padding:32px;border-radius:14px}input,button{display:block;width:100%;box-sizing:border-box;padding:12px;margin:6px 0 20px;border:1px solid #678;border-radius:6px;font:inherit}button{background:#08528e;color:white;cursor:pointer}a{color:#08528e}small{letter-spacing:2px}</style>
<main><small>LABINSTRO GLOBAL</small>
<h1><?= $reset ? 'Reset password' : 'Forgot password?' ?></h1>
<p role="status"><?= e($message) ?></p>
<?php if (!$done): ?><form method="post">
<?= csrf_field() ?>
<?php if ($reset): ?>
<input type="hidden" name="token" id="token">
<script>document.getElementById('token').value=location.hash.slice(1)</script>
<noscript>Enable JavaScript and reopen your email link.</noscript>
<label>New password (15 characters minimum)<input type="password" name="password" required minlength="15" autocomplete="new-password"></label>
<label>Confirm password<input type="password" name="confirm" required minlength="15" autocomplete="new-password"></label>
<button>Save password</button>
<?php else: ?>
<label>Registered admin email<input type="email" name="email" autocomplete="email" required></label>
<button>Send reset link</button>
<?php endif; ?></form><?php endif; ?>
<a href="login.php">Back to sign in</a></main></html>
