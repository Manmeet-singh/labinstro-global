<?php
declare(strict_types=1);
/** @var array $country */
/** @var array $cc */
$faqs = parse_faqs($cc['faqs'] ?? '');
$products = db_all('SELECT * FROM products WHERE is_active=1 AND category_id=? ORDER BY is_featured DESC, name LIMIT 8', [(int)$cc['category_id']]);
$topic = $cc['category_name'];
$heading = $topic.' in '.$country['name'];
$title = trim((string)$cc['seo_title']) ?: ($heading.' | LABINSTRO GLOBAL');
$description = trim((string)$cc['meta_description']) ?: excerpt($cc['intro_content'], 160);
$uaeGuide = $country['slug'] === 'uae' ? $cc['slug'] : '';
if ($uaeGuide === 'laboratory-equipment') {
    $heading = 'School laboratory equipment for Dubai and the UAE';
    $title = trim((string)$cc['seo_title']) ?: 'School Lab Equipment for Dubai & the UAE | Labinstro Global';
    $description = trim((string)$cc['meta_description']) ?: 'Plan a Dubai school laboratory order by class size. Compare glassware, storage and shared equipment, then request a quote for your UAE campus.';
} elseif ($uaeGuide === 'scientific-instruments') {
    $heading = 'Scientific instruments for Dubai and the UAE';
    $title = trim((string)$cc['seo_title']) ?: 'Scientific Instruments for Dubai & UAE | Labinstro Global';
    $description = trim((string)$cc['meta_description']) ?: 'Compare scientific instruments for Dubai labs by range, accuracy and accessories. Specify calibration needs and request a quote for delivery to the UAE.';
}
$meta = seo_meta([
    'title' => $title,
    'description' => $description ?: $heading.'. Browse products and request export pricing and shipping details for '.$country['name'].'.',
    'canonical' => $cc['canonical_url'] ?: (SITE_URL . '/' . $country['slug'] . '/' . $cc['slug'] . '/'),
    'robots' => $cc['robots'],
]);
$extraHead = faq_schema($faqs);
$crumbs = [
    ['name' => 'Home', 'url' => SITE_URL . '/'],
    ['name' => $country['name'], 'url' => SITE_URL . '/' . $country['slug'] . '/'],
    ['name' => $cc['category_name']],
];
require ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1><?= e($cc['h1'] ?: $heading) ?></h1>
    <p><?= e($cc['intro_content']) ?></p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= SITE_URL ?>/request-quote.php">Request a Quote</a>
      <a class="btn btn-outline" href="<?= SITE_URL ?>/<?= e($cc['category_slug']) ?>/">Full category catalogue</a>
    </div>
  </div>
</section>
<section class="section">
  <div class="container prose">
    <?php if ($uaeGuide === 'laboratory-equipment'): ?>
    <h2>How much glassware does a Dubai school lab need?</h2>
    <p>Start with the largest class using the lab at one time. For 24 students working in pairs, allow 12 sets. If each pair needs two 250 mL beakers and one 100 mL flask, list 24 beakers and 12 flasks before adding spares.</p>
    <p>Choose <a href="<?= e(SITE_URL) ?>/laboratory-glassware/beakers-conical-flasks/">beakers and conical flasks</a> by capacity. For shared kits, measure the narrowest aisle before selecting a <a href="<?= e(SITE_URL) ?>/lab-furniture/mobile-laboratory-furniture/mobile-storage-trolley/">mobile storage trolley</a>.</p>
    <p>For a <a href="<?= e(SITE_URL) ?>/request-quote.php">school lab quotation</a>, include the campus location, quantities by size and the date equipment is needed. List teacher demonstration items separately.</p>
    <?php elseif ($uaeGuide === 'scientific-instruments'): ?>
    <h2>Comparing instrument quotes for a Dubai laboratory</h2>
    <p>For a balance, list the maximum load including the container, the smallest reading you need and the accuracy your method requires. Check the instrument footprint before selecting a <a href="<?= e(SITE_URL) ?>/lab-furniture/laboratory-tables/balance-table/">balance table</a>.</p>
    <p>For <a href="<?= e(SITE_URL) ?>/biology-lab-equipment/microscopes-and-microscopy-equipment/">microscopes</a>, specify the sample type, objective lenses and whether you need a camera. Ask which accessories the quoted model includes.</p>
    <p>In your <a href="<?= e(SITE_URL) ?>/request-quote.php">instrument quotation request</a>, specify the UAE delivery location and any calibration certificate or traceability requirements so availability can be checked before purchase.</p>
    <?php endif; ?>
    <?php if (in_array($uaeGuide, ['laboratory-equipment', 'scientific-instruments'], true)): ?>
    <p><a href="<?= e(SITE_URL) ?>/uae/">Dubai and UAE delivery and distributor information</a></p>
    <?php endif; ?>
    <?= $cc['full_content'] ?>
    <div class="product-grid">
      <?php foreach ($products as $p) echo product_card($p); ?>
    </div>
    <?php if ($faqs): foreach ($faqs as $f): ?>
      <h3><?= e($f['question'] ?? '') ?></h3>
      <p><?= e($f['answer'] ?? '') ?></p>
    <?php endforeach; endif; ?>
  </div>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
