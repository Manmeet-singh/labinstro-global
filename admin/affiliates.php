<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/auth.php';
require_admin();
$actor=current_admin();
if (!$actor || !in_array($actor['role'],['admin','superadmin'],true)) {
    http_response_code(403);
    exit('Administrator access required.');
}
require_once dirname(__DIR__).'/includes/partner-account.php';
header('Cache-Control: no-store');
partner_setup();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $id=(int)post('id');
    $action=post('action');
    $ref=post('reference');
    $changed=0;
    $event=$action;
    $message='Review the fields and current status.';
    try {
        db()->beginTransaction();
        if ($action==='limits') {
            foreach (['INR','USD'] as $currency) {
                $value=post($currency);
                if (!preg_match('/^[0-9]{1,12}(?:[.][0-9]{1,2})?$/D',$value)) throw new InvalidArgumentException();
                $changed+=db_exec('UPDATE partner_minimum SET amount=? WHERE currency=?',[$value,$currency]);
            }
            $id=0;
        } elseif ($action==='member') {
            $before=db_one('SELECT m.email,m.status,i.verified FROM partner_members m LEFT JOIN partner_identity i ON i.member_id=m.id WHERE m.id=? FOR UPDATE',[$id]);
            $status=post('status');
            $rate=post('rate');
            if ($status==='active' && empty($before['verified'])) {
                $message='Email verification required before approval.';
            } elseif (in_array($status,['pending','active','suspended','rejected'],true) &&
                preg_match('/^[0-9]{1,2}(?:[.][0-9]{1,2})?$/D',$rate) && (float)$rate>=3 && (float)$rate<=5) {
                $changed=db_exec('UPDATE partner_members SET status=?,rate=? WHERE id=?',[$status,$rate,$id]);
                $event="member $status $rate%";
            }
        } elseif ($action==='confirm' && post('received')==='1') {
            $amount=post('amount');
            $currency=post('currency');
            if (preg_match('/^[0-9]{1,12}(?:[.][0-9]{1,2})?$/D',$amount) && (float)$amount>=1 &&
                in_array($currency,['INR','USD'],true) && $ref!=='' && mb_strlen($ref)<=80) {
                $changed=db_exec("UPDATE partner_leads l JOIN partner_members m ON m.id=l.member_id
                    SET l.amount=?,l.currency=?,l.order_ref=?,l.state='earned',l.confirmed=UTC_TIMESTAMP(),
                        l.commission=ROUND(CAST(? AS DECIMAL(14,2))*l.rate/100,2)
                    WHERE l.id=? AND l.state='pending' AND m.status='active'",[$amount,$currency,$ref,$amount,$id]);
            }
        } elseif ($action==='reject') {
            $changed=db_exec("UPDATE partner_leads SET state='rejected' WHERE id=? AND state='pending'",[$id]);
        } elseif ($action==='pay' && post('sent')==='1' && $ref!=='' && mb_strlen($ref)<=100) {
            $changed=db_exec("UPDATE partner_leads l JOIN partner_members m ON m.id=l.member_id
                SET l.state='paid',l.transfer_ref=?,l.paid=UTC_TIMESTAMP()
                WHERE l.id=? AND l.state='requested' AND m.status='active'",[$ref,$id]);
        }
        if ($changed) {
            db_exec('INSERT INTO partner_events(actor,event_name,record_id) VALUES(?,?,?)',[$actor['id'],$event,$id]);
            $message='Saved. No funds were transferred by this website.';
        }
        db()->commit();
        if ($changed && $action==='member' && $status==='active' && $before['status']!=='active') {
            partner_mail($id,$before['email'],'Application approved',"Your application has been approved. Your rate for new referrals is $rate%. Sign in at ".SITE_URL.'/affiliate.php');
        }
    } catch (Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        $changed=0;
        $message=($ex instanceof PDOException && ($ex->errorInfo[1]??0)==1062)
            ? 'Order reference already credited.' : 'Unable to save. Check the record and retry.';
    }
    flash_set($changed?'success':'error',$message);
    redirect(SITE_URL.'/admin/affiliates.php?'.http_build_query(array_intersect_key($_GET,array_flip(['view','offset','country']))));
}
$adminTitle='Affiliate partners';
$country=get('country');
$view=get('view','members');
$choices=['members','pending','earned','requested','paid','rejected'];
if (!in_array($view,$choices,true)) $view='members';
$offset=min(1000000,max(0,(int)get('offset')));
$filter=$country!==''?' AND m.country=?':'';
$args=$country!==''?[$country]:[];
$countries=db_all('SELECT DISTINCT country FROM partner_members ORDER BY country');
$counts=db_all("SELECT l.state,COUNT(*) n FROM partner_leads l JOIN partner_members m ON m.id=l.member_id WHERE 1 $filter GROUP BY l.state",$args);
$totals=array_column($counts,'n','state');
if ($view==='members') {
    $rows=db_all("SELECT m.id,m.name,m.email,m.country,m.status,m.code,m.clicks,m.rate,m.created,i.verified,i.mail_state,i.mail_time,
        (SELECT COUNT(*) FROM partner_leads l WHERE l.member_id=m.id) leads
        FROM partner_members m LEFT JOIN partner_identity i ON i.member_id=m.id WHERE 1 $filter ORDER BY (m.status='pending') DESC,m.id DESC LIMIT 31 OFFSET $offset",$args);
} else {
    $rows=db_all("SELECT l.*,m.email,m.country,m.name,m.status,
        IF(l.origin='RFQ',r.email,c.email) buyer, r.rfq_number,c.subject
        FROM partner_leads l JOIN partner_members m ON m.id=l.member_id
        LEFT JOIN rfq_requests r ON l.origin='RFQ' AND r.id=l.enquiry_id
        LEFT JOIN contact_inquiries c ON l.origin='Contact' AND c.id=l.enquiry_id
        WHERE l.state=? $filter ORDER BY l.id DESC LIMIT 31 OFFSET $offset",array_merge([$view],$args));
}
$history=db_all('SELECT e.*,a.username FROM partner_events e LEFT JOIN admins a ON a.id=e.actor ORDER BY e.id DESC LIMIT 50');
require __DIR__.'/layout-start.php';
?>
<style>
.aff {max-width:1100px;margin:auto;color:#0b3554}
.aff article,.aff nav{background:white;border:1px solid #d1dfea;border-radius:10px;padding:18px;margin:14px 0;overflow-wrap:anywhere}
.aff nav,.aff form{display:flex;flex-wrap:wrap;align-items:end;gap:12px}
.aff nav a{padding:8px;color:#085891}.aff nav a[aria-current=true]{background:#e1effb;font-weight:bold}
.aff input,.aff select{display:block;max-width:100%;width:auto;padding:9px;border:1px solid #a3b6c4;border-radius:6px}
.aff input[type=checkbox]{display:inline}.aff button{cursor:pointer}
</style>
<section class="aff">
<p><a href="../affiliate.php" target="_blank" rel="noopener">Open partner portal ↗</a> · Verify identity and payout details separately. All transfers are manual.</p>
<details><summary>Minimum payout by currency</summary>
<form method="post"><?= csrf_field() ?>
<?php foreach (db_all('SELECT * FROM partner_minimum ORDER BY currency') as $limit): ?>
<label><?= e($limit['currency']) ?><input required name="<?= e($limit['currency']) ?>" type="number" min="0" step="0.01" value="<?= e($limit['amount']) ?>"></label>
<?php endforeach; ?><button class="btn" name="action" value="limits">Save minimums</button></form>
<p>Zero disables the threshold. Requests include all earned commissions in one currency.</p></details>
<details><summary>Recent admin activity · last 50 changes across all countries</summary>
<?php foreach ($history as $event): ?>
<p><?= e($event['created']) ?> · <?= e($event['username']??'Former administrator') ?> ·
<?= e($event['event_name']) ?> · <?= str_starts_with($event['event_name'],'member')?'Partner':'Referral' ?> #<?= (int)$event['record_id'] ?></p>
<?php endforeach; ?>
</details>
<form method="get"><input type="hidden" name="view" value="<?= e($view) ?>">
<label>Country<select name="country"><option value="">All countries</option>
<?php foreach ($countries as $row): ?><option <?= $country===$row['country']?'selected':'' ?>><?= e($row['country']) ?></option><?php endforeach; ?>
</select></label><button class="btn">Filter</button></form>
<nav><?php foreach ($choices as $choice): ?>
<a aria-current="<?= $choice===$view?'true':'false' ?>" href="?view=<?= $choice ?>&amp;country=<?= rawurlencode($country) ?>"><?= $choice==='members'?'Partners':ucfirst($choice).' ('.(int)($totals[$choice]??0).')' ?></a>
<?php endforeach; ?></nav>
<?php if (!$rows): ?><article>No records in this view.</article><?php endif; ?>
<?php foreach (array_slice($rows,0,30) as $record): ?>
<article>
<strong><?= e($record['name']) ?> · <?= e($record['country']) ?></strong>
<p><?= e($record['email']) ?> · <?= e($record['status']) ?> · <?= e($record['created']) ?></p>
<?php if ($view==='members'): ?>
<p><?= $record['verified']?'Email verified':'Email unverified' ?> · <?= e($record['mail_state']??'No mail submitted') ?> <?= e($record['mail_time']) ?></p>
<p>Partner #<?= (int)$record['id'] ?> · <?= e($record['code']) ?> · <?= (int)$record['clicks'] ?> clicks · <?= (int)$record['leads'] ?> enquiries</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$record['id'] ?>">
<label>Approval<select name="status"><?php foreach (['pending','active','suspended','rejected'] as $st): ?>
<option <?= $record['status']===$st?'selected':'' ?>><?= $st ?></option><?php endforeach; ?></select></label>
<label>Future commission (%)<input type="number" name="rate" required value="<?= e($record['rate']) ?>" min="3" max="5" step=".01"></label>
<button class="btn" name="action" value="member">Save partner</button></form>
<?php else: ?>
<p>Referral #<?= (int)$record['id'] ?> · <?= e($record['rate']) ?>% ·
<?php if ($record['origin']==='RFQ'): ?><a href="rfq-view.php?id=<?= (int)$record['enquiry_id'] ?>"><?= e($record['rfq_number']) ?></a>
<?php else: ?><a href="inquiries.php">Contact #<?= (int)$record['enquiry_id'] ?></a> <?= e($record['subject']) ?><?php endif; ?>
· Buyer <?= e($record['buyer']) ?></p>
<?php if ($record['order_ref']): ?>
<p>Order <?= e($record['order_ref']) ?> · <?= e($record['currency'].' '.$record['amount']) ?> · Commission <b><?= e(partner_money($record)) ?></b></p>
<p>Confirmed <?= e($record['confirmed']) ?> UTC
<?= $record['requested']?' · Requested '.e($record['requested']).' UTC':'' ?>
<?= $record['paid']?' · Paid '.e($record['paid']).' UTC · '.e($record['transfer_ref']):'' ?></p>
<?php endif; ?>
<?php if ($view==='pending'): ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$record['id'] ?>">
<label>Unique order reference<input name="reference" maxlength="80" required></label>
<label>Eligible order amount<input name="amount" type="number" step=".01" min="1" required></label>
<label>Currency<select name="currency"><option>INR</option><option>USD</option></select></label>
<label><input type="checkbox" name="received" value="1" required> Payment received and referral verified</label>
<button class="btn" name="action" value="confirm">Credit commission</button>
</form>
<form method="post" onsubmit="return confirm('Reject this referral?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$record['id'] ?>">
<button name="action" value="reject">Reject referral</button></form>
<?php elseif ($view==='requested'): ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$record['id'] ?>">
<label>Transfer reference<input name="reference" required maxlength="100"></label>
<label><input type="checkbox" name="sent" value="1" required> I have transferred the commission</label>
<button class="btn" name="action" value="pay">Record payout</button></form>
<?php endif; ?>
<?php endif; ?>
</article>
<?php endforeach; ?>
<?php foreach ([-30=>'Previous',30=>'Next'] as $delta=>$label): if (($delta<0 && !$offset)||($delta>0 && count($rows)<=30)) continue; ?>
<a href="?<?= e(http_build_query(['view'=>$view,'country'=>$country,'offset'=>max(0,$offset+$delta)])) ?>"><?= $label ?></a>
<?php endforeach; ?>
</section>
<?php require __DIR__.'/layout-end.php'; ?>
