<?php
declare(strict_types=1);
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/includes/seo-functions.php';
require_once __DIR__.'/includes/affiliate.php';
init_request();
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
$error='';
$partner=null;
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        require_csrf();
        $action=post('action');
        if ($action==='logout') {
            unset($_SESSION['affiliate_partner']); session_regenerate_id(true); redirect(SITE_URL.'/affiliate.php');
        }
        $email=strtolower(post('email'));
        $password=(string)($_POST['password']??'');
        if ($action==='register') {
            $name=post('name'); $company=post('company'); $country=post('country');
            if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || strlen($password)<12 || strlen($password)>72 ||
                !$name || strlen($name)>150 || strlen($company)>150 || !$country || strlen($country)>100 || post('agree')!=='1') {
                $error='Please complete the required fields and use a password of 12–72 bytes.';
            } else {
                try {
                    db_exec("INSERT INTO affiliate_partners(name,email,company,country,password_hash,code) VALUES(?,?,?,?,?,?)",
                        [$name,$email,$company,$country,password_hash($password,PASSWORD_DEFAULT),bin2hex(random_bytes(12))]);
                    flash_set('success','Application received. The export desk will review your details.');
                    redirect(SITE_URL.'/affiliate.php');
                } catch (PDOException $ex) {
                    if ((string)$ex->getCode()!=='23000') throw $ex;
                    $error='Unable to register with these details. Contact the export desk if you already applied.';
                }
            }
        } elseif ($action==='login') {
            $p=db_one("SELECT *, (locked_until IS NULL OR locked_until<=NOW()) AS can_login FROM affiliate_partners WHERE email=?",[$email]);
            if ($p && (bool)$p['can_login'] && strlen($password)<=72 && password_verify($password,$p['password_hash'])) {
                db_exec("UPDATE affiliate_partners SET failures=0,locked_until=NULL WHERE id=?",[$p['id']]);
                if ($p['status']!=='active') $error='Your account is not active. Please contact the export desk.';
                else {
                    session_regenerate_id(true); $_SESSION['affiliate_partner']=(int)$p['id'];
                    redirect(SITE_URL.'/affiliate.php');
                }
            } else {
                if ($p && (bool)$p['can_login']) {
                    db_exec("UPDATE affiliate_partners SET locked_until=IF(failures>=4,DATE_ADD(NOW(),INTERVAL 15 MINUTE),NULL), failures=IF(failures>=4,0,failures+1) WHERE id=?",[$p['id']]);
                }
                $error='Invalid sign-in or temporarily locked account.';
            }
        }
    }
    if (!empty($_SESSION['affiliate_partner'])) {
        $partner=db_one("SELECT id,name,code,rate_bps FROM affiliate_partners WHERE id=? AND status='active'",[(int)$_SESSION['affiliate_partner']]);
        if (!$partner) unset($_SESSION['affiliate_partner']);
    }
    $rows=$partner?db_all("SELECT q.rfq_number,r.created_at,c.invoice,c.commission_paise,c.status FROM affiliate_referrals r JOIN rfq_requests q ON q.id=r.rfq_id LEFT JOIN affiliate_commissions c ON c.rfq_id=r.rfq_id WHERE r.partner_id=? ORDER BY r.created_at DESC LIMIT 100",[$partner['id']]):[];
    $totals=$partner?db_one("SELECT COALESCE(SUM(CASE WHEN c.status='approved' THEN c.commission_paise ELSE 0 END),0) due,COALESCE(SUM(CASE WHEN c.status='paid' THEN c.commission_paise ELSE 0 END),0) paid FROM affiliate_referrals r JOIN affiliate_commissions c ON c.rfq_id=r.rfq_id WHERE r.partner_id=?",[$partner['id']]):[];
} catch (PDOException $ex) {
    error_log('Affiliate portal unavailable: '.$ex->getCode()); http_response_code(503);
    exit('Partner portal is temporarily unavailable. Contact the export desk.');
}
$meta=seo_meta(['title'=>'Affiliate Partner Program | LABINSTRO GLOBAL','description'=>'Refer institutional laboratory equipment buyers to our export desk.','canonical'=>SITE_URL.'/affiliate.php']);
$crumbs=[['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'Affiliate partners']];
require __DIR__.'/includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Labinstro Global Partner Program</h1><p>Connect laboratories, schools and distributors with our scientific equipment export desk.</p></div></section>
<section class="section"><div class="container" style="max-width:1000px">
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($f=flash_get()): ?><div class="alert alert-success"><?= e($f['msg']) ?></div><?php endif; ?>
<?php if ($partner): ?>
<h2>Welcome, <?= e($partner['name']) ?></h2>
<p>Current rate: <?= number_format((int)$partner['rate_bps']/100,2) ?>% of eligible net paid sales. Rate is fixed for each referred RFQ.</p>
<label for="referral-link">Your personal referral link</label>
<input id="referral-link" readonly value="<?= e(SITE_URL.'/request-quote.php?ref='.$partner['code']) ?>" onclick="this.select()">
<p>Share this link directly with interested buyers. Keep the link intact.</p>
<div class="form-row"><div class="info-card"><h3>Approved, unpaid</h3><?= e(affiliate_money((int)$totals['due'])) ?></div><div class="info-card"><h3>Paid commission</h3><?= e(affiliate_money((int)$totals['paid'])) ?></div></div>
<h3>Recent referral activity</h3><div style="overflow:auto"><table><thead><tr><th>RFQ</th><th>Date</th><th>Commission</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['rfq_number']) ?></td><td><?= e($r['created_at']) ?></td><td><?= $r['invoice']?e(affiliate_money((int)$r['commission_paise'])):'—' ?></td><td><?= e($r['status']??'Enquiry received') ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4">No referrals yet.</td></tr><?php endif; ?></tbody></table></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn btn-outline">Sign out</button></form>
<?php else: ?>
<div class="form-row"><div class="info-card" style="padding:24px">
<h2>Become an affiliate</h2><p>Apply free of charge. After approval, receive your personal link. Commission applies only to qualifying verified paid orders, not clicks or enquiries.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="register">
<label>Full name <input name="name" required maxlength="150"></label>
<label>Company <input name="company" maxlength="150"></label>
<label>Country <input name="country" required maxlength="100"></label>
<label>Business email <input type="email" name="email" required maxlength="190"></label>
<label>Password <input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
<label><input style="width:auto" type="checkbox" name="agree" value="1" required> I will refer genuine buyers, disclose my commission relationship and avoid spam or misleading claims. I understand applications and commissions require review.</label>
<button class="btn btn-primary">Apply to join</button></form></div>
<div class="info-card" style="padding:24px"><h2>Partner sign in</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="login">
<label>Business email <input type="email" name="email" required autocomplete="username"></label><label>Password <input type="password" name="password" required autocomplete="current-password"></label><button class="btn btn-primary">Sign in</button></form>
<p>Need help? <a href="<?= e(SITE_URL.'/contact.php') ?>">Contact the export desk</a>.</p></div></div>
<h3>How it works</h3><ol><li>Apply and wait for approval.</li><li>Share your personal RFQ link with qualified buyers.</li><li>Our export team follows up and verifies the sale.</li><li>Track approved and paid commissions in your account.</li></ol>
<p>Net eligible sales exclude taxes, shipping, discounts and refunds. The export desk confirms applicable rates and payout terms before approval. No payment is made for self-referrals.</p>
<?php endif; ?></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
