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
