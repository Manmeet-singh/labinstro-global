<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';

$q = get('q');
$pageNum = max(1, (int)get('page', '1'));
$items = [];
$total = 0;
$pg = paginate(0, 1, 12);
if ($q !== '') {
    $like = '%' . $q . '%';
    $sqlWhere = '(p.name LIKE ? OR p.product_code LIKE ? OR p.model LIKE ? OR p.keywords LIKE ? OR p.applications LIKE ? OR c.name LIKE ? OR s.name LIKE ?)';
    $params = [$like, $like, $like, $like, $like, $like, $like];
    $total = (int)db_one(
        "SELECT COUNT(*) c FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN subcategories s ON s.id=p.subcategory_id WHERE p.is_active=1 AND $sqlWhere",
        $params
    )['c'];
    $pg = paginate($total, $pageNum, 12);
    $items = db_all(
        "SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN subcategories s ON s.id=p.subcategory_id WHERE p.is_active=1 AND $sqlWhere ORDER BY p.name,p.id LIMIT {$pg['per']} OFFSET {$pg['offset']}",
        $params
    );
}
$meta = seo_meta([
    'title' => ($q ? 'Search: ' . $q . ' | ' : 'Search | ') . 'LABINSTRO GLOBAL',
    'description' => 'Search scientific products by name, code, model, category or application.',
    'canonical' => SITE_URL . '/search.php',
    'robots' => 'noindex,follow',
]);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'Search']];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1>Search scientific products</h1>
    <form class="header-search" method="get" action="<?= SITE_URL ?>/search.php">
      <input aria-label="Search catalogue" type="search" name="q" value="<?= e($q) ?>" placeholder="Search Scientific Products..." required>
      <button type="submit">Search</button>
    </form>
    <?php if ($q !== ''): ?><p><?= (int)$total ?> result(s) for “<?= e($q) ?>”.</p><?php endif; ?>
  </div>
</section>
<section class="section">
  <div class="container">
    <h2 class="sr-only">Search results</h2>
    <?php if ($q !== '' && !$items): ?>
      <p>No matching products. Try a product code or category name, or <a href="<?= SITE_URL ?>/request-quote.php">send an RFQ</a> with your specification.</p>
    <?php elseif ($items): ?>
      <div class="product-grid"><?php foreach ($items as $p) echo product_card($p); ?></div>
      <?= pagination_html($pg, SITE_URL . '/search.php?q=' . rawurlencode($q)) ?>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
