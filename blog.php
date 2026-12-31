<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';
$cats = db_all('SELECT * FROM blog_categories WHERE is_active=1 ORDER BY sort_order');
$catSlug = get('category');
$where = 'is_published=1';
$params = [];
if ($catSlug !== '') {
    $bc = db_one('SELECT * FROM blog_categories WHERE slug=? AND is_active=1', [$catSlug]);
    if (!$bc) render_404();
    $catSlug = $bc['slug'];
    $where .= ' AND blog_category_id=?';
    $params[] = (int)$bc['id'];
}
$pageNum = max(1, (int)get('page','1'));
$total = (int)db_one("SELECT COUNT(*) c FROM blogs WHERE $where", $params)['c'];
$pg = paginate($total, $pageNum, 9);
if ($pageNum > $pg['pages']) render_404();
$listUrl = SITE_URL.'/blog.php'.($catSlug !== '' ? '?category='.rawurlencode($catSlug) : '');
$listCanonical = $listUrl.($pageNum > 1 ? ($catSlug !== '' ? '&' : '?').'page='.$pageNum : '');
$listTitle = ($bc['name'] ?? 'Knowledge Center').($pageNum > 1 ? ' | Page '.$pageNum : '');
$posts = db_all("SELECT * FROM blogs WHERE $where ORDER BY published_at DESC, id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
require_once __DIR__.'/includes/buyer-articles.php';
$guides = ($catSlug === '' && $pageNum === 1) ? buyer_articles() : [];
$meta = seo_meta([
    'title' => $listTitle.' | LABINSTRO GLOBAL',
    'description' => 'Guides on laboratory equipment, hospital furniture, glassware selection, school labs and export documentation.',
    'canonical' => $listCanonical,
    'robots' => !$total && !$guides ? 'noindex,follow' : 'index,follow',
]);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'Blog']];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1><?= e($listTitle) ?></h1>
    <p>Practical notes for buyers specifying laboratory and hospital equipment for international supply.</p>
    <div class="flag-list">
      <a href="<?= SITE_URL ?>/blog.php">All</a>
      <?php foreach ($cats as $c): ?>
      <a href="<?= SITE_URL ?>/blog.php?category=<?= e($c['slug']) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if ($guides): ?>
    <h2>Equipment buying checklists</h2>
    <div class="blog-grid">
      <?php foreach ($guides as $key=>$guide): ?>
      <article class="blog-card" style="padding:18px">
        <h3><a href="<?= e(SITE_URL.'/knowledge/'.$key.'/') ?>"><?= e($guide['title']) ?></a></h3>
        <p><?= e($guide['summary']) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if (!$posts && !$guides): ?>
      <p>No articles in this section yet.</p>
    <?php elseif ($posts): ?>
    <h2>More articles</h2>
    <div class="blog-grid">
      <?php foreach ($posts as $b): ?>
      <article class="blog-card" style="padding:18px">
        <p class="product-card__code"><?= e(substr((string)$b['published_at'],0,10)) ?></p>
        <h3><a href="<?= SITE_URL ?>/knowledge/<?= e($b['slug']) ?>/"><?= e($b['title']) ?></a></h3>
        <p><?= e($b['excerpt']) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
    <?= pagination_html($pg, $listUrl) ?>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
