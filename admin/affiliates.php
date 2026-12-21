<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/auth.php';
require_once dirname(__DIR__).'/includes/affiliate.php';
require_admin();
header('Cache-Control: no-store');
if ((current_admin()['role']??'')!=='superadmin') { http_response_code(403); exit('Superadmin access required.'); }
affiliate_install();
$adminTitle='Affiliate partners';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $action=post('action'); $id=(int)post('id');
    $message='Changes saved.';
    try {
        if ($action==='partner') {
            $status=post('status'); $rate=affiliate_paise(post('rate'));
            if (!in_array($status,['pending','active','disabled'],true) || $rate===null || $rate>10000)
                throw new InvalidArgumentException('Check status and commission rate (0–100%).');
            db_exec("UPDATE affiliate_partners SET status=?,rate_bps=? WHERE id=?",[$status,$rate,$id]);
        } elseif ($action==='invoice') {
            $rfq=db_one("SELECT r.rate_bps FROM affiliate_referrals r JOIN rfq_requests q ON q.id=r.rfq_id WHERE r.rfq_id=?",[$id]);
            $net=affiliate_paise(post('net')); $invoice=post('invoice');
            if (!$rfq || $net===null || $net<=0 || !$invoice || strlen($invoice)>190 || post('verified')!=='1')
                throw new InvalidArgumentException('Confirm receipt of payment, invoice number and eligible INR amount.');
            db_exec("INSERT INTO affiliate_commissions(rfq_id,invoice,net_paise,commission_paise) VALUES(?,?,?,?)",
                [$id,$invoice,$net,affiliate_commission($net,(int)$rfq['rate_bps'])]);
        } elseif ($action==='paid') {
            $reference=post('reference');
            if (!$reference || strlen($reference)>190 || post('verified')!=='1')
                throw new InvalidArgumentException('Confirm actual payout and enter a payment reference.');
            if (!db_exec("UPDATE affiliate_commissions SET status='paid',payment_reference=?,paid_at=NOW() WHERE id=? AND status='approved'",[$reference,$id]))
                throw new InvalidArgumentException('Only an approved commission can be marked paid.');
        } elseif ($action==='void') {
            if (!db_exec("UPDATE affiliate_commissions SET status='void' WHERE id=? AND status='approved'",[$id]))
                throw new InvalidArgumentException('Only unpaid approved commissions can be voided.');
        } else throw new InvalidArgumentException('Unknown action.');
        flash_set('success',$message);
    } catch (InvalidArgumentException $ex) { flash_set('error',$ex->getMessage()); }
    catch (PDOException $ex) { error_log('Affiliate admin write: '.$ex->getCode()); flash_set('error','Unable to save. Check for a duplicate invoice or contact support.'); }
    redirect(SITE_URL.'/admin/affiliates.php');
}
$view=get('view','partners'); if (!in_array($view,['partners','referrals','commissions'],true)) $view='partners';
$offset=min(10000000,max(0,(int)get('offset')));
$sql=[
 'partners'=>"SELECT id,name,email,company,country,status,rate_bps FROM affiliate_partners ORDER BY (status='pending') DESC,id DESC",
 'referrals'=>"SELECT r.rfq_id,r.rate_bps,q.rfq_number,q.company_name,p.name partner,r.created_at FROM affiliate_referrals r JOIN rfq_requests q ON q.id=r.rfq_id JOIN affiliate_partners p ON p.id=r.partner_id ORDER BY r.created_at DESC",
 'commissions'=>"SELECT c.*,q.rfq_number,p.name partner FROM affiliate_commissions c JOIN affiliate_referrals r ON r.rfq_id=c.rfq_id JOIN rfq_requests q ON q.id=r.rfq_id JOIN affiliate_partners p ON p.id=r.partner_id ORDER BY c.id DESC"
];
$rows=db_all($sql[$view]." LIMIT 26 OFFSET $offset");
require __DIR__.'/layout-start.php';
?>
<p>Approve genuine business partners. The default proposed rate is 5%; confirm it with each partner. Rates are locked at referral creation.</p>
<nav><?php foreach (['partners','referrals','commissions'] as $tab): ?><a class="btn" href="?view=<?= $tab ?>"><?= ucfirst($tab) ?></a> <?php endforeach; ?></nav>
<?php foreach(array_slice($rows,0,25) as $r): ?>
<div class="card" style="padding:18px;margin:14px 0;background:white;overflow-wrap:anywhere">
<?php if ($view==='partners'): ?>
<h3><?= e($r['name']) ?> · <?= e($r['company']) ?></h3><p><?= e($r['email']) ?> · <?= e($r['country']) ?></p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="partner"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<label>Status <select name="status"><?php foreach(['pending','active','disabled'] as $s): ?><option <?= $r['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select></label>
<label>Commission (%) <input type="number" min="0" max="100" step=".01" name="rate" required value="<?= number_format((int)$r['rate_bps']/100,2,'.','') ?>"></label>
<button class="btn">Save partner</button></form>
<?php elseif($view==='referrals'): ?>
<h3><a href="rfq-view.php?id=<?= (int)$r['rfq_id'] ?>"><?= e($r['rfq_number']) ?></a> · <?= e($r['company_name']) ?></h3>
<p><?= e($r['partner']) ?> · <?= number_format((int)$r['rate_bps']/100,2) ?>% · <?= e($r['created_at']) ?></p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="invoice"><input type="hidden" name="id" value="<?= (int)$r['rfq_id'] ?>">
<label>Unique paid invoice number <input name="invoice" required maxlength="190"></label><label>Eligible net amount received (INR) <input name="net" type="number" min=".01" max="999999999.99" step=".01" required></label>
<label><input style="width:auto" type="checkbox" name="verified" value="1" required> I verified genuine sale, payment receipt, net amount, and refund status.</label><button class="btn">Approve commission</button></form>
<?php else: ?>
<h3><?= e($r['invoice']) ?> · <?= e($r['rfq_number']) ?></h3><p><?= e($r['partner']) ?> · Net <?= e(affiliate_money((int)$r['net_paise'])) ?> · Commission <?= e(affiliate_money((int)$r['commission_paise'])) ?> · <?= e($r['status']) ?></p>
<?php if($r['status']==='approved'): ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="paid"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><label>Actual payment reference <input name="reference" maxlength="190" required></label><label><input style="width:auto" type="checkbox" name="verified" value="1" required> I have already transferred this commission.</label><button class="btn">Record payout</button></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="void"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn">Void unpaid commission</button></form>
<?php elseif($r['status']==='paid'): ?><p>Payment reference: <?= e($r['payment_reference']) ?> · <?= e($r['paid_at']) ?></p><?php endif; ?>
<?php endif; ?></div><?php endforeach; ?>
<?php if (!$rows): ?><p>No records yet.</p><?php endif; ?>
<?php if ($offset): ?><a href="?view=<?= $view ?>&amp;offset=<?= max(0,$offset-25) ?>">Previous</a><?php endif; ?>
<?php if(count($rows)>25): ?><a href="?view=<?= $view ?>&amp;offset=<?= $offset+25 ?>">Next</a><?php endif; ?>
<?php require __DIR__.'/layout-end.php'; ?>
