<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';
init_request();
$sent = !empty($_SESSION['contact_saved']);
unset($_SESSION['contact_saved']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = post('name');
    $email = post('email');
    $message = post('message');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        flash_set('error', 'Please provide name, a valid email and a message.');
    } else {
        db_exec('INSERT INTO contact_inquiries (name,company,country,email,phone,subject,message,source_url,source_page,status) VALUES (?,?,?,?,?,?,?,?,?,?)', [
            $name, post('company'), post('country'), $email, post('phone'), post('subject'), $message,
            source_url(), post('source_page', 'contact'), 'new'
        ]);
        require_once __DIR__.'/includes/enquiry-status.php';
        $contactId=(int)db_insert_id();
        require_once __DIR__.'/includes/partners.php';
        partner_capture('Contact',$contactId,$email);
        notify_sales('Contact', $contactId, 'Contact inquiry from ' . $name, post('subject') . "\n" . $message . "\n" . $email);
        $_SESSION['contact_saved'] = true;
        redirect(SITE_URL.'/contact.php');
    }
}
$page = db_one("SELECT * FROM pages WHERE slug='contact'");
$meta = seo_meta([
    'title' => $page['seo_title'] ?? 'Contact LABINSTRO GLOBAL',
    'description' => $page['meta_description'] ?? 'Contact the export desk.',
    'canonical' => SITE_URL . '/contact.php',
]);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'Contact Us']];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1>Contact us</h1>
    <p><?= e(setting('email')) ?> · <?= e(setting('phone')) ?></p>
    <p><?= nl2br(e(setting('address'))) ?></p>
  </div>
</section>
<section class="section">
  <div class="container split">
    <div>
      <?php if ($sent): ?>
      <script>
        if (typeof window.gtag === 'function') {
          window.gtag('event', 'generate_lead', {form_type: 'contact'});
        }
      </script>
        <div class="alert alert-success">Thank you. Your inquiry has been recorded. The export desk will respond by email.</div>
      <?php else: ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="source_url" value="<?= e(current_url()) ?>">
        <input type="hidden" name="source_page" value="contact">
        <div class="form-row">
          <div><label>Name *</label><input name="name" required></div>
          <div><label>Company</label><input name="company"></div>
        </div>
        <div class="form-row">
          <div><label>Country</label><input name="country"></div>
          <div><label>Email *</label><input type="email" name="email" required></div>
        </div>
        <div class="form-row">
          <div><label>Phone</label><input name="phone"></div>
          <div><label>Subject</label><input name="subject" value="<?= e(get('subject')) ?>"></div>
        </div>
        <label>Message *</label>
        <textarea name="message" required></textarea>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Send inquiry</button></div>
      </form>
      <?php endif; ?>
    </div>
    <div>
      <?php if ($embed = setting('maps_embed')): ?>
        <div class="info-card"><?= $embed ?></div>
      <?php else: ?>
        <div class="info-card" style="padding:20px">
          <h3>Export desk</h3>
          <p>Use this form for general inquiries. For multi-product quotations, use <a href="<?= SITE_URL ?>/request-quote.php">Request a Quote</a>.</p>
          <p><a href="<?= e(whatsapp_link('Hello LABINSTRO GLOBAL')) ?>" target="_blank" rel="noopener">WhatsApp</a></p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
