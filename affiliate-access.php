<?php
declare(strict_types=1);
require __DIR__.'/includes/partner-account.php';
start_web_session();
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex');
partner_setup();
$task=get('task');
if (!in_array($task,['verify','reset'],true)) redirect(SITE_URL.'/affiliate.php');
$err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $password=is_string($_POST['password']??null)?$_POST['password']:'';
    if ($task==='reset' && (strlen($password)<12 || strlen($password)>72 || str_contains($password,chr(0)) || $password!==($_POST['repeat']??null))) {
        $err='Use matching passwords of 12–72 bytes.';
    } elseif (!partner_limit('redeem',20)) {
        $err='Please try again later.';
    } else {
        $digest=hash('sha256',post('token'));
        $owner=db_one('SELECT member_id FROM partner_tokens WHERE digest=?',[$digest]);
        if ($owner) {
            $id=(int)$owner['member_id'];
            db()->beginTransaction();
            try {
                $user=db_one('SELECT email FROM partner_members WHERE id=? FOR UPDATE',[$id]);
                $used=db_exec('DELETE FROM partner_tokens WHERE digest=? AND purpose=? AND expires>UTC_TIMESTAMP() AND member_id=?',[$digest,$task,$id]);
                if ($user && $used) {
                    db_exec('DELETE FROM partner_tokens WHERE member_id=?',[$id]);
                    if ($task==='reset') {
                        db_exec('UPDATE partner_members SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
                    }
                    db_exec('UPDATE partner_identity SET verified=COALESCE(verified,UTC_TIMESTAMP()),version=version+1 WHERE member_id=?',[$id]);
                    db()->commit();
                    unset($_SESSION['partner_id'],$_SESSION['partner_version']);
                    session_regenerate_id(true);
                    if ($task==='reset') partner_mail($id,$user['email'],'Password changed','Your partner password was changed. Contact the export team immediately if this was unexpected.');
                    flash_set('success',$task==='reset'?'Password updated. Please sign in.':'Email verified. Sign in to check your approval status.');
                    redirect(SITE_URL.'/affiliate.php');
                }
                db()->rollBack();
            } catch (Throwable $e) {
                if (db()->inTransaction()) db()->rollBack();
                throw $e;
            }
        }
        $err='This link is invalid or expired. Request another link from the partner portal.';
    }
}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Labinstro Global | Partner access</title>
<style>body{background:#092c4a;color:#092c4a;font:16px/1.5 system-ui;margin:0;padding:6vw}main{background:white;max-width:420px;margin:auto;padding:28px;border-radius:16px;border-top:5px solid #dd6622}button,input{width:100%;padding:12px;margin:8px 0 16px;box-sizing:border-box;font:inherit}button{background:#095796;color:white;border:none;border-radius:6px;cursor:pointer}</style>
<main><b>LABINSTRO GLOBAL</b>
<h1><?= $task==='reset'?'Reset partner password':'Verify your email' ?></h1>
<p role="alert"><?= e($err) ?></p>
<form method="post"><?= csrf_field() ?><input type="hidden" id="token" name="token" value="<?= e(post('token')) ?>">
<?php if ($task==='reset'): ?>
<label>New password (12–72 bytes)<input type="password" autocomplete="new-password" required minlength="12" maxlength="72" name="password"></label>
<label>Repeat new password<input type="password" autocomplete="new-password" required name="repeat"></label>
<?php else: ?><p>Confirm your email to continue your partner application.</p><?php endif; ?>
<button><?= $task==='reset'?'Save password':'Verify my email' ?></button></form>
<a href="affiliate.php">Return to partner portal</a></main>
<script>if(location.hash)document.getElementById('token').value=location.hash.slice(1)</script></html>
