<?php
declare(strict_types=1);
require __DIR__.'/includes/partner-account.php';
require_once __DIR__.'/includes/seo-functions.php';
partner_setup();
$meta=seo_meta(['title'=>'Referral programme terms | LABINSTRO GLOBAL','canonical'=>SITE_URL.'/affiliate-terms.php']);
require __DIR__.'/includes/header.php';
?>
<section class="container prose" style="max-width:800px;padding-block:40px">
<h1>Referral programme terms</h1>
<h2>Joining and promotion</h2>
<p>Applications are free. Verify your email and wait for manual approval. Use accurate claims, disclose your commission clearly alongside every referral link and get permission before contacting potential buyers. Do not spam, impersonate Labinstro, submit false leads or refer yourself.</p>
<h2>Attribution and privacy</h2>
<p>We count visits to referral links. When a visitor agrees, a cookie remembers the first eligible partner on that browser for up to 90 days. Visitors may remove it on the <a href="affiliate.php#terms">partner page</a>. This ends future tracking. Existing enquiry records remain. Only website contact and quotation forms qualify. Direct calls, WhatsApp messages and email are outside this system.</p>
<h2>Commission and payment</h2>
<p>The dashboard shows your rate for new enquiries. The rate recorded at enquiry time applies to the eligible amount confirmed by our team after customer payment. Each eligible enquiry can earn one commission. Duplicate orders and invalid referrals are excluded. Clicks and enquiries alone do not earn commission.</p>
<p>Request the entire eligible balance for one currency at a time. Current minimums are</p>
<ul><?php foreach (db_all('SELECT * FROM partner_minimum ORDER BY currency') as $item): ?><li><?= e($item['currency'].' '.$item['amount']) ?></li><?php endforeach; ?></ul>
<p>We check payment details separately and settle manually without currency conversion. Do not submit banking credentials on the website. Keep your payment records and comply with applicable tax and disclosure requirements.</p>
<h2>Account reviews</h2>
<p>We may reject invalid applications or suspend accounts for review. Suspension pauses new referrals and payments. For a dispute, send the referral number and supporting information through <a href="<?= SITE_URL ?>/contact/">Contact us</a>.</p>
<a href="affiliate.php" class="btn btn-primary">Partner portal</a>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
