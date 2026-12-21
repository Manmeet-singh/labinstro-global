<?php
declare(strict_types=1);
require __DIR__.'/includes/partner-account.php';
start_web_session();
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');
partner_setup();
$partner=partner_current();
$row=$partner?db_one("SELECT * FROM partner_leads WHERE id=? AND member_id=? AND state='paid'",[(int)get('id'),$partner['id']]):null;
if (!$row) { http_response_code(404); exit('Invoice unavailable.'); }
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Commission payment · LG-<?= (int)$row['id'] ?></title>
<style>body{max-width:750px;padding:5vw;margin:auto;font:17px/1.6 system-ui;color:#103650}h1{border-bottom:3px solid #ed7625}td,th{padding:12px;border-bottom:1px solid #dde5ed;text-align:left;overflow-wrap:anywhere}table{width:100%;table-layout:fixed}button{padding:12px} @media print{nav{display:none}}</style>
<h1>LABINSTRO GLOBAL</h1><h2>Commission invoice · LG-<?= (int)$row['id'] ?></h2>
<p>Paid to <?= e($partner['name'].' · '.$partner['country']) ?><br><?= e($partner['email']) ?></p>
<table>
<?php foreach (['Payment date (UTC)'=>$row['paid'],'Referral'=>'#'.$row['id'],'Eligible amount'=>$row['currency'].' '.$row['amount'],'Rate'=>$row['rate'].'%','Commission paid'=>partner_money($row),'Transfer reference'=>$row['transfer_ref']] as $key=>$value): ?>
<tr><th><?= e($key) ?></th><td><?= e($value) ?></td></tr>
<?php endforeach; ?></table>
<p>This payment record is for reconciliation only. Obtain any required statutory tax invoice separately.</p>
<nav><button onclick="window.print()">Print / Save PDF</button> · <a href="affiliate.php">Partner dashboard</a></nav></html>
