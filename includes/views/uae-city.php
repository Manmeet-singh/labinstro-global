<?php
declare(strict_types=1);

$cityName = $guide['name'];
$cityUrl = SITE_URL . '/uae/' . $parts[1] . '/';
$meta = seo_meta([
    'title' => $guide['heading'] . ' | Labinstro Global',
    'description' => $guide['description'],
    'canonical' => $cityUrl,
    'robots' => $country['robots'],
]);
$crumbs = [
    ['name'=>'Home', 'url'=>SITE_URL.'/'],
    ['name'=>'UAE', 'url'=>SITE_URL.'/uae/'],
    ['name'=>$cityName, 'url'=>$cityUrl],
];
$cityWhatsApp = whatsapp_link("Hello Labinstro Global, I need a quotation for delivery to $cityName, UAE. My equipment list and quantities are ");
$hasWhatsApp = preg_match('~^https://wa\.me/[0-9]{7,15}\?~', $cityWhatsApp);
$quoteLink = SITE_URL.'/request-quote.php?destination='.$parts[1];
require ROOT_PATH . '/includes/header.php';
require_once ROOT_PATH . '/includes/guide-links.php';
$available = array_column(db_all('SELECT slug FROM country_category_pages WHERE country_id=? AND is_active=1', [(int)$country['id']]), 'slug');
?>
<section class="page-hero">
  <div class="container">
    <h1><?= e($guide['heading']) ?></h1>
    <p><?= e($guide['description']) ?></p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= e($quoteLink) ?>">Request a quote</a>
      <?php if ($hasWhatsApp): ?>
      <a class="btn btn-outline" href="<?= e($cityWhatsApp) ?>">WhatsApp enquiry</a>
      <?php endif; ?>
      <a class="btn btn-outline" href="#arabic" lang="ar" dir="rtl">دليل الطلب بالعربية</a>
    </div>
  </div>
</section>
<section class="section">
  <div class="container prose">
    <?php if ($parts[1] === 'dubai'): ?>
    <h2>Buying lab equipment for Dubai?</h2>
    <p><a href="<?= e(SITE_URL) ?>/Labinstro-Dubai-Lab-Checklist.pdf">Download the Dubai purchasing checklist (PDF)</a> to compare glassware, microscopes, furniture and freight costs.</p>
    <p>Choose a delivery point to start your quote. You can edit it before sending.</p>
    <div class="flag-list">
      <a href="<?= e($quoteLink) ?>&amp;handover=campus">Quote for campus delivery</a>
      <a href="<?= e($quoteLink) ?>&amp;handover=jebel-ali">Quote for Jebel Ali pickup</a>
    </div>
    <?php endif; ?>
    <h2><?= e($guide['task']) ?></h2>
    <ol>
      <?php foreach ($guide['steps'] as $step): ?>
      <li><?= e($step) ?></li>
      <?php endforeach; ?>
    </ol>
    <h2>Browse equipment</h2>
    <div class="flag-list">
      <?php foreach ($guide['links'] as $label => $path): ?>
      <?php if (str_starts_with($path, '/uae/')): ?>
        <?php if (in_array(trim(substr($path, 5), '/'), $available, true)): ?>
          <a href="<?= e(SITE_URL.$path) ?>"><?= e($label) ?></a>
        <?php endif; ?>
      <?php else: ?>
        <?= guide_range_link($navCats, $path, $label) ?>
      <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <h2>Sample quotation request</h2>
    <blockquote><?= e($guide['example']) ?></blockquote>
    <p>Include your required date. Confirm availability, freight terms and the delivery point in the written quotation.</p>
    <p><a href="<?= e($quoteLink) ?>">Request a quote for <?= e($cityName) ?></a> · <a href="<?= e(SITE_URL) ?>/shipping.php">Export and shipping guide</a></p>
    <section id="arabic" lang="ar" dir="rtl">
      <h2><?= e($guide['ar']) ?></h2>
      <p><?= e($guide['summary']) ?></p>
      <a href="<?= e($quoteLink) ?>">اطلب عرض سعر (النموذج بالإنجليزية)</a>
      <?php if ($hasWhatsApp): ?>
      · <a href="<?= e(whatsapp_link('مرحباً، أود طلب عرض سعر للمعدات المختبرية مع التوصيل إلى '.$guide['cityAr'])) ?>">تواصل عبر واتساب</a>
      <?php endif; ?>
    </section>
    <p><a href="<?= e(SITE_URL) ?>/uae/">All UAE buying guides</a></p>
  </div>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
