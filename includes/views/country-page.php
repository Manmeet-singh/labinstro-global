<?php
declare(strict_types=1);
/** @var array $country */
$region = $country['region_id'] ? db_one('SELECT * FROM regions WHERE id=?', [(int)$country['region_id']]) : null;
$faqs = parse_faqs($country['faqs'] ?? '');
$featCats = [];
if (!empty($country['featured_category_ids'])) {
    $ids = array_filter(array_map('intval', explode(',', $country['featured_category_ids'])));
    if ($ids) {
        $in = implode(',', $ids);
        $featCats = db_all("SELECT * FROM categories WHERE id IN ($in) AND is_active=1");
    }
}
if (!$featCats) {
    $featCats = db_all('SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order LIMIT 6');
}
$featProds = featured_products(4);
$ccPages = db_all('SELECT ccp.*, c.name category_name FROM country_category_pages ccp JOIN categories c ON c.id=ccp.category_id WHERE ccp.country_id=? AND ccp.is_active=1', [(int)$country['id']]);
$topic = 'Scientific and laboratory equipment';
$heading = $topic.' in '.$country['name'];
$title = trim((string)$country['seo_title']) ?: ($heading.' | LABINSTRO GLOBAL');
$description = trim((string)$country['meta_description']) ?: excerpt($country['intro_content'], 160);
if ($country['slug'] === 'ethiopia') {
    if (!trim((string)$country['seo_title'])) $title = 'Laboratory Equipment Enquiries for Ethiopia | Labinstro Global';
    if (!trim((string)$country['meta_description'])) $description = 'Planning a laboratory in Ethiopia? Send your equipment list, quantities and delivery city to check availability and shipping options.';
}
$isUae = $country['slug'] === 'uae';
if ($isUae) {
    $heading = 'Laboratory equipment for Dubai and the UAE';
    $title = trim((string)$country['seo_title']) ?: 'Laboratory Equipment for Dubai & the UAE | Labinstro Global';
    $description = trim((string)$country['meta_description']) ?: 'Request an export quote for Dubai or another UAE emirate. Compare school lab equipment, glassware and scientific instruments and specify your delivery point.';
}
$marketGuide = (require ROOT_PATH.'/includes/export-markets.php')[$country['slug']] ?? null;
$marketQuote = SITE_URL.'/request-quote.php?market='.rawurlencode($country['slug']);
if ($marketGuide) {
    $stockTitle = 'Scientific Equipment Exporter to '.$country['name'];
    if (!$country['seo_title'] || $title === $stockTitle.' | LABINSTRO GLOBAL') {
        $title = 'Laboratory Equipment for '.$country['name'].' | Export Quotes & Delivery';
    }
    if (!$country['meta_description'] || str_starts_with($description, 'LABINSTRO GLOBAL is a scientific equipment exporter serving buyers in ')) {
        $description = $marketGuide['description'] ?? excerpt('Request a lab equipment quote for '.$country['name'].'. '.$marketGuide['copy'], 160);
    }
}
$meta = seo_meta([
    'title' => $title,
    'description' => $description ?: $heading.'. Browse products and request export pricing and shipping details for '.$country['name'].'.',
    'canonical' => $country['canonical_url'] ?: (SITE_URL . '/' . $country['slug'] . '/'),
    'robots' => $country['robots'],
    'og_image' => $country['featured_image'] ?? '',
]);
$extraHead = faq_schema($faqs);
$crumbs = [
    ['name' => 'Home', 'url' => SITE_URL . '/'],
    ['name' => 'Worldwide', 'url' => SITE_URL . '/worldwide.php'],
    ['name' => $country['name']],
];
require ROOT_PATH . '/includes/header.php';
?>
<section class="country-hero">
  <div class="container">
    <p class="product-card__code"><?= e($country['country_code']) ?> · <?= e($country['currency_preference']) ?> · <?= e($country['target_language']) ?></p>
    <h1><?= e($country['h1'] ?: ($isUae ? $heading : 'Scientific Equipment Supplier in ' . $country['name'])) ?></h1>
    <p><?= e($country['intro_content']) ?></p>
    <?php if ($country['slug'] === 'ethiopia'): ?>
      <p>For deliveries to Ethiopia, include the destination city, quantities and any documentation requirements. Ask for a quotation that identifies freight terms and the proposed delivery point. <a href="<?= e(SITE_URL) ?>/shipping.php">Shipping information</a></p>
    <?php endif; ?>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= e($marketQuote) ?>">Request a Quote</a>
      <a class="btn btn-outline" href="<?= e(SITE_URL.'/distributor.php?market='.rawurlencode($country['slug'])) ?>">Become a Distributor</a>
      <a class="btn btn-ghost" href="<?= SITE_URL ?>/contact/">Contact</a>
    </div>
  </div>
</section>
<section class="section">
  <div class="container prose">
    <?php if ($isUae): ?>
    <h2>UAE delivery guides by city</h2>
    <div class="flag-list">
      <?php foreach (require __DIR__ . '/../uae-cities.php' as $citySlug => $cityGuide): ?>
      <a href="<?= e(SITE_URL.'/uae/'.$citySlug.'/') ?>"><?= e($cityGuide['name']) ?> · <span lang="ar" dir="rtl"><?= e($cityGuide['cityAr']) ?></span></a>
      <?php endforeach; ?>
    </div>
    <h2>Planning a laboratory order for Dubai</h2>
    <p>State where the shipment should reach you. A quote to Jebel Ali Port and a quote to a school in Dubai can cover different costs. Ask which freight, clearance and final delivery charges are included before comparing totals.</p>
    <ul>
      <?php $uaeCategories = array_column($ccPages, 'slug'); ?>
      <?php if (in_array('laboratory-equipment', $uaeCategories, true)): ?>
      <li><a href="<?= e(SITE_URL) ?>/uae/laboratory-equipment/">School laboratory equipment</a> — plan quantities by practical group and check storage needs.</li>
      <?php endif; ?>
      <?php if (in_array('scientific-instruments', $uaeCategories, true)): ?>
      <li><a href="<?= e(SITE_URL) ?>/uae/scientific-instruments/">Scientific instruments</a> — compare measurement ranges, accessories and documentation.</li>
      <?php endif; ?>
      <li><a href="<?= e(SITE_URL.'/distributor.php?market='.rawurlencode($country['slug'])) ?>">UAE distributor enquiries</a> — tell us which institutions you supply, the product lines you cover and your expected order quantities.</li>
    </ul>
    <?php endif; ?>
    <?php if ($marketGuide): ?>
    <h2><?= e($marketGuide['heading']) ?></h2>
    <p><?= e($marketGuide['copy']) ?></p>
    <?php if (!empty($marketGuide['ranges'])):
        require_once ROOT_PATH.'/includes/guide-links.php';
        $rangeLinks = [];
        foreach ($marketGuide['ranges'] as $path=>$label) {
            $link = guide_range_link($navCats, '/'.$path.'/', $label);
            if (str_starts_with($link, '<a ')) $rangeLinks[] = $link;
        }
        if ($rangeLinks): ?>
        <p>Browse equipment for your quote · <?= implode(' · ', $rangeLinks) ?></p>
        <?php endif; ?>
    <?php endif; ?>
    <p>Choose a delivery point for your quote. You can change it on the form.</p>
    <div class="flag-list">
      <?php foreach ($marketGuide['points'] as $key=>$point): ?>
      <a href="<?= e($marketQuote.'&point='.rawurlencode($key)) ?>">Quote for <?= e($point) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?= $country['full_content'] ?>
    <h2>Request an export quote for <?= e($country['name']) ?></h2>
    <p>Include the product codes, quantities and destination city or port in <?= e($country['name']) ?>.
    <?php if (!empty($country['currency_preference'])): ?>
    Ask whether pricing in <?= e($country['currency_preference']) ?> is available.
    <?php endif; ?>
    Confirm local import requirements with your customs broker before ordering.</p>
    <a href="<?= SITE_URL ?>/shipping.php">Review packing, freight and customs information</a>
    <?php if ($ccPages): ?>
    <h2>Category pages for <?= e($country['name']) ?></h2>
    <div class="flag-list">
      <?php foreach ($ccPages as $cc): ?>
      <a href="<?= SITE_URL ?>/<?= e($country['slug']) ?>/<?= e($cc['slug']) ?>/"><?= e($cc['h1'] ?: $cc['category_name']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <h2>Major product categories</h2>
    <div class="cat-grid">
      <?php foreach ($featCats as $c): ?>
      <article class="cat-card">
        <div class="icon-blob"><?= e(mb_substr($c['name'],0,1)) ?></div>
        <h3><?= e($c['name']) ?></h3>
        <p><?= e($c['short_description']) ?></p>
        <a href="<?= SITE_URL ?>/<?= e($c['slug']) ?>/">View category</a>
      </article>
      <?php endforeach; ?>
    </div>
    <h2>Featured products</h2>
    <div class="product-grid">
      <?php foreach ($featProds as $p) echo product_card($p); ?>
    </div>
    <?php if ($faqs): ?>
    <h2>Questions from buyers in <?= e($country['name']) ?></h2>
    <?php foreach ($faqs as $f): ?>
      <h3><?= e($f['question'] ?? '') ?></h3>
      <p><?= e($f['answer'] ?? '') ?></p>
    <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($region): ?>
    <p>Also see regional coverage: <a href="<?= SITE_URL ?>/<?= e($region['slug']) ?>/"><?= e($region['name']) ?></a>.</p>
    <?php endif; ?>
  </div>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
