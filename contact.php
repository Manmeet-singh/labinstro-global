<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';
// Keep old bookmarks and prefilled subjects. Accept existing POSTs without replaying them.
if (in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'], true)
    && in_array(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), ['/contact.php','/contact'], true)) {
    $params = $_GET;
    unset($params['_route']);
    header('Location: '.SITE_URL.'/contact/'.($params ? '?'.http_build_query($params) : ''), true, 301);
    exit;
}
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
        notify_sales('Contact', $contactId, 'Contact inquiry from ' . $name, enquiry_details([
            'Name'=>$name, 'Company'=>post('company'), 'Country'=>post('country'),
            'Email'=>$email, 'Phone'=>post('phone'), 'Subject'=>post('subject'), 'Message'=>$message
        ]));
        $_SESSION['contact_saved'] = true;
        redirect(SITE_URL.'/contact/');
    }
}
$page = db_one("SELECT content,robots FROM pages WHERE slug='contact' AND is_active=1");
$meta = seo_meta([
    'title' => 'Contact the Export Desk | LABINSTRO GLOBAL',
    'description' => 'Send a product question to the Labinstro Global export desk or request a quotation for laboratory equipment.',
    'canonical' => SITE_URL . '/contact/',
    'robots' => ($page['robots'] ?? '') ?: 'index,follow',
]);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'Contact Us']];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1>Contact us</h1>
    <p><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a> · <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p>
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
      <form id="contact-enquiry" method="post" action="<?= e(SITE_URL) ?>/contact/">
        <?= csrf_field() ?>
        <input type="hidden" name="source_url" value="<?= e(current_url()) ?>">
        <input type="hidden" name="source_page" value="contact">
        <div class="form-row">
          <div><label for="contact-name">Name *</label><input id="contact-name" autocomplete="name" name="name" required value="<?= e(post('name')) ?>"></div>
          <div><label for="contact-company">Company</label><input id="contact-company" autocomplete="organization" name="company" value="<?= e(post('company')) ?>"></div>
        </div>
        <div class="form-row">
          <div><label for="contact-country">Country</label><input id="contact-country" autocomplete="country-name" name="country" value="<?= e(post('country')) ?>"></div>
          <div><label for="contact-email">Email *</label><input id="contact-email" autocomplete="email" type="email" name="email" required value="<?= e(post('email')) ?>"></div>
        </div>
        <div class="form-row">
          <div><label for="contact-phone">Phone</label><input id="contact-phone" autocomplete="tel" type="tel" name="phone" value="<?= e(post('phone')) ?>"></div>
          <div><label for="contact-subject">Subject</label><input id="contact-subject" autocomplete="off" name="subject" value="<?= e(post('subject',get('subject'))) ?>"></div>
        </div>
        <label for="contact-message">Message *</label>
        <textarea id="contact-message" name="message" required><?= e(post('message')) ?></textarea>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Send inquiry</button></div>
      </form>
      <?php endif; ?>
    </div>
    <div>
      <?php if ($embed = setting('maps_embed')): ?>
        <div class="info-card"><?= $embed ?></div>
      <?php else: ?>
        <div class="info-card" style="padding:20px">
          <h2>Export desk</h2>
          <p>Use this form for general inquiries. For multi-product quotations, use <a href="<?= SITE_URL ?>/request-quote.php">Request a Quote</a>.</p>
          <p><a href="<?= e(whatsapp_link('Hello LABINSTRO GLOBAL')) ?>" target="_blank" rel="noopener">WhatsApp</a></p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php if (!empty($page['content'])): ?>
<section class="section"><div class="container prose"><?= $page['content'] ?></div></section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
