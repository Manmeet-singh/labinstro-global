<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';
init_request();
$sent = !empty($_SESSION['distributor_saved']);
unset($_SESSION['distributor_saved']);
$selected = is_array($_POST['categories'] ?? null) ? $_POST['categories'] : [];
$cats = db_all('SELECT name FROM categories WHERE is_active=1 ORDER BY sort_order');
$countryHint = '';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && is_string($_GET['market'] ?? null)) {
    $market = db_one('SELECT id,name FROM countries WHERE slug=? AND is_active=1', [get('market')]);
    if ($market) {
        $countryHint = $market['name'];
        if (is_string($_GET['section'] ?? null)) {
            $interest = db_one('SELECT c.name FROM country_category_pages cc JOIN categories c ON c.id=cc.category_id
                WHERE cc.country_id=? AND cc.slug=? AND cc.is_active=1 AND c.is_active=1', [(int)$market['id'],get('section')]);
            if ($interest) $selected[] = $interest['name'];
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $company = post('company_name');
    $person = post('contact_person');
    $country = post('country');
    $email = post('email');
    if ($company === '' || $person === '' || $country === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('error', 'Company, contact person, country and a valid email are required.');
    } else {
        $interested = implode(', ', array_intersect(array_column($cats,'name'), array_filter($selected,'is_string')));
        db_exec('INSERT INTO distributors (company_name,contact_person,country,city,email,phone,whatsapp,website,current_business,categories_interested,annual_estimate,market_coverage,message,source_url,source_page,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            $company, $person, $country, post('city'), $email, post('phone'), post('whatsapp'), post('website'),
            post('current_business'), $interested, post('annual_estimate'), post('market_coverage'), post('message'),
            source_url(), post('source_page', 'distributor'), 'new'
        ]);
        require_once __DIR__.'/includes/enquiry-status.php';
        notify_sales('Distributor', (int)db_insert_id(), 'Distributor application: ' . $company, enquiry_details([
            'Contact'=>$person, 'Company'=>$company, 'Country'=>$country, 'City'=>post('city'),
            'Email'=>$email, 'Phone'=>post('phone'), 'WhatsApp'=>post('whatsapp'),
            'Website'=>post('website'), 'Current business'=>post('current_business'), 'Categories'=>$interested, 'Market coverage'=>post('market_coverage'), 'Message'=>post('message')
        ]));
        $_SESSION['distributor_saved'] = true;
        redirect(SITE_URL.'/distributor.php');
    }
}
$page = db_one("SELECT * FROM pages WHERE slug='distributor'");
$meta = seo_meta([
    'title' => 'Laboratory Equipment Distributor Application | LABINSTRO GLOBAL',
    'description' => 'Apply to distribute Labinstro Global products. Share your market coverage, product interests and company details.',
    'canonical' => SITE_URL . '/distributor.php',
]);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'Become a Distributor']];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1>Become a laboratory equipment distributor</h1>
    <p>We invite laboratory suppliers, scientific equipment companies, healthcare equipment dealers and educational equipment distributors worldwide to discuss representation in their markets.</p>
  </div>
</section>
<section class="section">
  <div class="container" style="max-width:860px">
    <?= $page['content'] ?? '' ?>
    <h2>Distributor application</h2>
    <?php if ($sent): ?>
      <div class="alert alert-success">Application received. The partnerships desk will review coverage and categories before contacting you.</div>
    <?php else: ?>
    <p>Tell us which cities you serve, who buys from you and which products you need. Only the four fields marked * are required.</p>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="source_url" value="<?= e(current_url()) ?>">
      <input type="hidden" name="source_page" value="distributor">
      <div class="form-row">
        <div><label for="partner-company_name">Company name *</label><input id="partner-company_name" autocomplete="organization" name="company_name" required value="<?= e(post('company_name')) ?>"></div>
        <div><label for="partner-contact_person">Contact person *</label><input id="partner-contact_person" autocomplete="name" name="contact_person" required value="<?= e(post('contact_person')) ?>"></div>
      </div>
      <div class="form-row">
        <div><label for="partner-country">Country *</label><input id="partner-country" autocomplete="country-name" name="country" required value="<?= e(post('country',$countryHint)) ?>"></div>
        <div><label for="partner-city">City</label><input id="partner-city" autocomplete="address-level2" name="city" value="<?= e(post('city')) ?>"></div>
      </div>
      <div class="form-row">
        <div><label for="partner-email">Email *</label><input id="partner-email" autocomplete="email" type="email" name="email" required value="<?= e(post('email')) ?>"></div>
        <div><label for="partner-phone">Phone</label><input id="partner-phone" autocomplete="tel" type="tel" name="phone" value="<?= e(post('phone')) ?>"></div>
      </div>
      <details style="margin:16px 0" <?= $selected || $_SERVER['REQUEST_METHOD']==='POST' ? 'open' : '' ?>>
      <summary style="cursor:pointer;font-weight:700">Add territory, product interests or a message (optional)</summary>
      <div class="form-row">
        <div><label for="partner-whatsapp">WhatsApp</label><input id="partner-whatsapp" type="tel" name="whatsapp" value="<?= e(post('whatsapp')) ?>"></div>
        <div><label for="partner-website">Website</label><input id="partner-website" oninvalid="this.closest('details').open=true" autocomplete="url" type="url" name="website" placeholder="https://" value="<?= e(post('website')) ?>"></div>
      </div>
      <label for="partner-current_business">Current business</label>
      <input id="partner-current_business" name="current_business" value="<?= e(post('current_business')) ?>">
      <fieldset><legend>Product categories of interest</legend>
      <div class="flag-list" style="margin:8px 0 16px">
        <?php foreach ($cats as $c): ?>
        <label style="font-weight:500"><input type="checkbox" name="categories[]" <?= in_array($c['name'], $selected, true) ? 'checked' : '' ?> value="<?= e($c['name']) ?>"> <?= e($c['name']) ?></label>
        <?php endforeach; ?>
      </div>
      </fieldset>
      <label for="partner-annual_estimate">Annual business estimate</label>
      <input id="partner-annual_estimate" name="annual_estimate" placeholder="USD / local currency" value="<?= e(post('annual_estimate')) ?>">
      <label for="partner-market_coverage">Existing market coverage</label>
      <textarea id="partner-market_coverage" placeholder="Cities, sales channels and customer types" name="market_coverage"><?= e(post('market_coverage')) ?></textarea>
      <label for="partner-message">Message</label>
      <textarea id="partner-message" name="message"><?= e(post('message')) ?></textarea>
      </details>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Submit application</button></div>
    </form>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
