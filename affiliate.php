<?php
declare(strict_types=1);
require_once __DIR__.'/includes/partner-account.php';
require_once __DIR__.'/includes/seo-functions.php';
start_web_session();
header('Cache-Control: private, no-store');
partner_setup();
$home=SITE_URL.'/affiliate.php';
$member=partner_current();
$limits=array_column(db_all('SELECT * FROM partner_minimum'),'amount','currency');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $action=post('action');
    $email=strtolower(post('email'));
    $pw=is_string($_POST['password']??null)?$_POST['password']:'';
    $msg='Please review your details and try again.';
    $ok=false;
    if ($action==='allow' || $action==='decline') {
        $code=post('code');
        if ($action==='allow' && $code!=='' && $code===($_SESSION['partner_offer']??null) && !partner_visit()) {
            $token=bin2hex(random_bytes(32));
            if (db_exec("INSERT INTO partner_visits(token,member_id,expires)
                SELECT ?,id,UTC_TIMESTAMP()+INTERVAL 90 DAY FROM partner_members
                WHERE code=? AND status='active' AND id<>?",[hash('sha256',$token),$code,$member['id']??0])) {
                partner_cookie($token);
            }
        }
        unset($_SESSION['partner_offer']);
        $path=post('path');
        redirect(SITE_URL.(preg_match('~^/(?!/)[a-zA-Z0-9/_-]*(?:[.]php)?$~D',$path)?$path:'/'));
    } elseif ($action==='forget') {
        if (is_string($_COOKIE['lab_partner']??null)) {
            db_exec('DELETE FROM partner_visits WHERE token=?',[hash('sha256',$_COOKIE['lab_partner'])]);
        }
        partner_cookie('');
        $ok=true;
        $msg='Referral cookie removed.';
    } elseif ($action==='logout') {
        unset($_SESSION['partner_id'],$_SESSION['partner_offer']);
        session_regenerate_id(true);
        redirect($home);
    } elseif (!$member && in_array($action,['reset','verify'],true)) {
        if (partner_limit('access',10) && filter_var($email,FILTER_VALIDATE_EMAIL)) {
            $account=db_one('SELECT m.id,m.email,i.verified FROM partner_members m LEFT JOIN partner_identity i ON i.member_id=m.id WHERE m.email=?',[$email]);
            if ($account && ($action==='reset' || !$account['verified'])) {
                partner_link((int)$account['id'],$account['email'],$action);
            }
        }
        $ok=true;
        $msg='If eligible, check your email and spam folder for a link valid for 30 minutes.';
    } elseif (!$member && $action==='register') {
        $name=post('name');
        $country=post('country');
        if (!partner_limit('join',6)) {
            $msg='Please wait 15 minutes before applying again.';
        } elseif (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || !$name || !$country ||
            mb_strlen($name)>100 || mb_strlen($country)>80 || post('agree')!=='1' ||
            strlen($pw)<12 || strlen($pw)>72 || str_contains($pw,chr(0))) {
            $msg='Enter your name, country, valid email and a password of 12–72 bytes. Accept the programme terms.';
        } else {
            try {
                db_exec('INSERT INTO partner_members(name,country,email,password_hash,code) VALUES(?,?,?,?,?)',
                    [$name,$country,$email,password_hash($pw,PASSWORD_DEFAULT),strtoupper(bin2hex(random_bytes(8)))]);
                partner_link((int)db_insert_id(),$email,'verify');
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1]??0)!=1062) throw $ex;
            }
            $ok=true;
            $msg='Check your email to verify a new application. Manual approval follows verification.';
        }
    } elseif (!$member && $action==='login') {
        $msg='Invalid email or password.';
        if (!partner_limit('login',15)) {
            $msg='Please wait 15 minutes before trying again.';
        } else {
            $user=db_one('SELECT m.id,m.password_hash,i.verified,i.version FROM partner_members m LEFT JOIN partner_identity i ON i.member_id=m.id WHERE m.email=?',[$email]);
            if ($user && password_verify($pw,$user['password_hash'])) {
                if (!$user['verified']) {
                    flash_set('error','Verify your email before signing in. Use Resend verification below.');
                    redirect($home);
                }
                session_regenerate_id(true);
                $_SESSION['partner_version']=$user['version'];
                $_SESSION['partner_id']=$user['id'];
                unset($_SESSION['partner_offer']);
                redirect($home);
            }
        }
    } elseif ($member && $member['status']==='active' && $action==='withdraw') {
        $ok=partner_request((int)$member['id'],post('currency'));
        $msg=$ok?'Payout requested. Our team will verify payment details separately.':'No eligible balance or payout minimum not reached.';
    }
    flash_set($ok?'success':'error',$msg);
    redirect($home);
}
$meta=seo_meta(['title'=>'Referral partners | LABINSTRO GLOBAL','canonical'=>$home,
    'description'=>'Refer laboratory equipment buyers and track enquiries and commissions.',
    'robots'=>$member?'noindex,nofollow':'index,follow']);
require __DIR__.'/includes/header.php';
?>
<style>
.partners{max-width:1120px;margin:auto;padding:32px 18px 60px;color:#103451}
.partners .panels{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr));gap:18px;align-items:start}
.partners article{background:white;border:1px solid #d4e1eb;border-radius:12px;padding:22px;margin:14px 0;overflow:auto}
.partners .banner{background:#082b49;color:white;border-top:4px solid #e76928;border-radius:12px;padding:24px}
.partners .banner h1,.partners .banner p{color:white;margin:6px 0}
.partners label{display:block;margin:12px 0}
.partners input:not([type=checkbox]){display:block;width:100%;padding:11px;border:1px solid #9eb4c7;border-radius:6px}
.partners table{width:100%;text-align:left;border-collapse:collapse}
.partners th,.partners td{padding:12px;border-bottom:1px solid #dae3eb;white-space:nowrap}
</style>
<section class="partners">
<div class="banner">
<p>LABINSTRO GLOBAL · REFERRAL PARTNERS</p>
<h1><?= $member?'Partner dashboard':'Refer laboratory equipment buyers' ?></h1>
<?php if (!$member): ?><p>Apply for free. Once approved, share your link and track enquiries and commissions here.</p><a href="#signin" style="color:white;text-decoration:underline">Already a partner? Sign in</a><?php endif; ?>
</div>
<?php if (!$member): ?>
<div class="panels">
<article id="join"><h2>Apply to join</h2>
<form method="post" action="<?= e($home) ?>"><?= csrf_field() ?>
<input type="hidden" name="action" value="register">
<label>Full name <input name="name" required maxlength="100" autocomplete="name"></label>
<label>Country <input name="country" required maxlength="80" autocomplete="country-name"></label>
<label>Business email <input type="email" name="email" required maxlength="190" autocomplete="email"></label>
<label>Create a password (12–72 bytes) <input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
<label><input type="checkbox" name="agree" required value="1"> I agree to the <a href="affiliate-terms.php">programme terms</a>.</label>
<button class="btn btn-primary">Submit application</button></form></article>
<article id="signin"><h2>Partner sign in</h2>
<form method="post" action="<?= e($home) ?>"><?= csrf_field() ?>
<input type="hidden" name="action" value="login">
<label>Email <input type="email" required name="email" autocomplete="username"></label>
<label>Password <input type="password" required name="password" autocomplete="current-password"></label>
<button class="btn btn-primary">Sign in</button></form>
<details style="margin-top:18px"><summary>Forgot password or need email verification?</summary>
<form method="post"><?= csrf_field() ?><label>Registered email<input type="email" name="email" required></label>
<button class="btn btn-primary" name="action" value="reset">Reset password</button>
<button class="btn btn-outline" name="action" value="verify">Resend verification</button></form></details></article>
</div>
<?php else: ?>
<article><form method="post" style="float:right"><?= csrf_field() ?><button class="btn" name="action" value="logout">Sign out</button></form>
<h2><?= e($member['name']) ?></h2>
<p>Account status · <strong><?= e(ucfirst($member['status'])) ?></strong></p>
<?php if ($member['status']==='active'): ?>
<label>Your referral link <input readonly onclick="this.select()" value="<?= e(SITE_URL.'/?ref='.$member['code']) ?>"></label>
<p>New enquiry rate · <?= e($member['rate']) ?>% &nbsp; | &nbsp; Referral clicks · <?= (int)$member['clicks'] ?></p>
<?php elseif ($member['status']==='pending'): ?>Your application is awaiting manual review.
<?php else: ?>Contact the export team for assistance with your account.<?php endif; ?>
</article>
<?php
$offset=min(1000000,max(0,(int)get('offset')));
$leads=db_all("SELECT * FROM partner_leads WHERE member_id=? ORDER BY id DESC LIMIT 51 OFFSET $offset",[$member['id']]);
$totals=db_all("SELECT state,currency,COUNT(*) n,SUM(commission) commission FROM partner_leads WHERE member_id=? GROUP BY state,currency",[$member['id']]);
?>
<?php require __DIR__.'/includes/partner-tools.php'; ?>
<div class="panels">
<?php foreach ($totals as $t): ?><article><strong><?= e(ucfirst($t['state'])) ?> · <?= (int)$t['n'] ?></strong>
<?php if ($t['currency']): ?><h2><?= e(partner_money($t)) ?></h2><?php endif; ?>
<?php if ($member['status']==='active' && $t['state']==='earned'): ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="currency" value="<?= e($t['currency']) ?>">
<p>Minimum <?= e($t['currency'].' '.$limits[$t['currency']]) ?></p>
<button class="btn btn-primary" name="action" value="withdraw" <?= $t['commission']<$limits[$t['currency']]?'disabled':'' ?>>Request full balance</button></form>
<?php endif; ?></article><?php endforeach; ?>
</div>
<article><h2>Enquiries and commissions</h2>
<?php if (!$leads): ?>No referrals recorded yet.<?php else: ?>
<table><tr><th>Referral</th><th>Date</th><th>Status</th><th>Rate</th><th>Commission</th><th>Payout</th></tr>
<?php foreach (array_slice($leads,0,50) as $l): ?>
<tr><td><?= e($l['origin']) ?> #<?= (int)$l['id'] ?></td><td><?= e(substr($l['created'],0,10)) ?></td>
<td><?= e($l['state']) ?></td><td><?= e($l['rate']) ?>%</td><td><?= $l['currency']?e(partner_money($l)):'—' ?></td>
<td><?php if ($l['state']==='paid'): ?>
<a href="affiliate-invoice.php?id=<?= (int)$l['id'] ?>">Print invoice</a>
<?php else: ?><?= e($l['paid']??$l['requested']??'—') ?><?php endif; ?></td></tr>
<?php endforeach; ?></table>
<?php endif; ?>
<?php if ($offset): ?><a href="?offset=<?= max(0,$offset-50) ?>">Previous</a><?php endif; ?>
<?php if (count($leads)>50): ?><a href="?offset=<?= $offset+50 ?>">Next</a><?php endif; ?>
</article>
<?php endif; ?>
<article id="terms"><h2>Programme terms</h2><a href="affiliate-terms.php">Read full terms and payout limits</a>
<p>Share your link with permission and disclose that you may earn commission. No spam, false claims, self-referrals or duplicate orders. Clicks alone do not earn commission.</p>
<p>With the visitor’s consent, the first eligible referral is remembered in that browser for 90 days. Clearing the cookie ends tracking. Only contact forms and quote requests on this site qualify. We review enquiries and may reject invalid referrals.</p>
<p>The rate at enquiry time applies to the eligible order amount once payment is confirmed. Request your full eligible balance separately for each currency. Our team verifies and processes INR or USD payouts manually. Never send passwords or banking credentials through this page.</p>
<?php if (isset($_COOKIE['lab_partner'])): ?><form method="post"><?= csrf_field() ?><button class="btn" name="action" value="forget">Remove referral cookie</button></form><?php endif; ?>
</article></section>
<?php require __DIR__.'/includes/footer.php'; ?>
