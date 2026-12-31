<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';
$slug = get('slug');
$b = db_one('SELECT b.*, bc.name cat_name FROM blogs b LEFT JOIN blog_categories bc ON bc.id=b.blog_category_id WHERE b.slug=? AND b.is_published=1', [$slug]);
$guide = null;
if (!$b) {
    require_once __DIR__.'/includes/buyer-articles.php';
    $guide = buyer_articles()[$slug] ?? null;
    if (!$guide) render_404();
    $b = ['id'=>0, 'title'=>$guide['title'], 'author'=>'Labinstro Global', 'cat_name'=>'Buying guide',
        'excerpt'=>$guide['summary'], 'seo_title'=>'', 'meta_description'=>'', 'robots'=>'index,follow',
        'canonical_url'=>SITE_URL.'/knowledge/'.$slug.'/', 'og_image'=>'', 'featured_image'=>'',
        'content'=>'', 'tags'=>'', 'published_at'=>''];
}
$articlePath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if (in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)
    && in_array($articlePath, ['/blog/'.$slug, '/blog/'.$slug.'/', '/knowledge/'.$slug], true)) {
    $query = $_GET;
    unset($query['slug'], $query['_route']);
    header('Location: '.SITE_URL.'/knowledge/'.rawurlencode($slug).'/'.($query ? '?'.http_build_query($query) : ''), true, 301);
    exit;
}
$more = db_all('SELECT title, slug FROM blogs WHERE is_published=1 AND id<>? ORDER BY published_at DESC LIMIT 4', [(int)$b['id']]);
$meta = seo_meta([
    'title' => $b['seo_title'] ?: ($b['title'] . ' | LABINSTRO GLOBAL'),
    'description' => $b['meta_description'] ?: $b['excerpt'],
    'canonical' => $b['canonical_url'] ?: (SITE_URL . '/knowledge/' . $b['slug'] . '/'),
    'robots' => $b['robots'],
    'og_type' => 'article',
    'og_image' => $b['og_image'] ?: $b['featured_image'],
]);
$extraHead = $guide ? json_ld([
    '@context'=>'https://schema.org', '@type'=>'Article', 'headline'=>$b['title'],
    'description'=>$b['excerpt'], 'mainEntityOfPage'=>$b['canonical_url'],
    'author'=>['@type'=>'Organization','name'=>$b['author'],'url'=>SITE_URL.'/']
]) : article_schema($b);
$crumbs = [
    ['name'=>'Home','url'=>SITE_URL.'/'],
    ['name'=>'Blog','url'=>SITE_URL.'/blog.php'],
    ['name'=>$b['title']],
];
require __DIR__ . '/includes/header.php';
?>
<article class="section">
  <div class="container prose" style="max-width:820px">
    <p class="product-card__code"><?= e($b['author']) ?><?php if ($b['published_at']): ?> · <?= e(substr((string)$b['published_at'],0,10)) ?><?php endif; ?><?php if ($b['cat_name']): ?> · <?= e($b['cat_name']) ?><?php endif; ?></p>
    <h1><?= e($b['title']) ?></h1>
    <?php if ($b['featured_image']): ?>
      <img src="<?= e(media_url($b['featured_image'])) ?>" alt="<?= e($b['image_alt'] ?: $b['title']) ?>">
    <?php endif; ?>
    <?php if ($guide): ?>
    <p><?= e($guide['summary']) ?></p>
    <?php foreach ($guide['sections'] as $heading=>$paragraph): ?>
      <h2><?= e($heading) ?></h2><p><?= e($paragraph) ?></p>
    <?php endforeach; ?>
    <?php require __DIR__.'/includes/guide-calculator.php'; ?>
    <h2>Quotation checklist</h2>
    <ul><?php foreach ($guide['check'] as $item): ?><li><?= e($item) ?></li><?php endforeach; ?></ul>
    <h2>Example enquiry</h2>
    <blockquote><?= e($guide['example']) ?></blockquote>
    <?php require_once __DIR__.'/includes/guide-links.php'; ?>
    <?php if (isset($guide['product'])):
        $relatedProduct = db_one("SELECT p.name, p.slug FROM products p JOIN categories c ON c.id=p.category_id
            WHERE p.slug=? AND p.is_active=1 AND c.is_active=1 AND p.robots LIKE 'index%' LIMIT 1", [$guide['product']]);
        if ($relatedProduct): ?>
          <p>Product details &mdash; <a href="<?= e(SITE_URL.'/product/'.public_product_slug($relatedProduct['slug']).'/') ?>"><?= e($relatedProduct['name']) ?></a></p>
        <?php endif;
    endif; ?>
    <?php $rangeLink = guide_range_link($navCats, '/'.$guide['range'], 'Browse this equipment range');
    if (str_starts_with($rangeLink, '<a ')): ?>
      <p><?= $rangeLink ?></p>
    <?php endif; ?>
    <p><button type="button" class="btn btn-outline" id="copy-guide">Copy article link</button> <span role="status" id="copy-status"></span></p>
    <script>
    document.getElementById('copy-guide').onclick=async()=>{
        const address=document.querySelector('link[rel=canonical]').href;
        const status=document.getElementById('copy-status');
        try {await navigator.clipboard.writeText(address);status.textContent='Link copied';}
        catch {status.textContent=address;}
    };
    </script>
    <?php else: ?>
    <?= $b['content'] ?>
    <?php endif; ?>
    <?php if ($b['tags']): ?><p>Tags: <?= e($b['tags']) ?></p><?php endif; ?>
    <p><a class="btn btn-primary" href="<?= SITE_URL ?>/request-quote.php<?= $guide ? '?guide='.rawurlencode($slug) : '' ?>">Request a Quote</a></p>
    <?php if ($guide): ?><p>Supplying laboratories in your market? <a href="<?= SITE_URL ?>/distributor.php">Enquire about international distribution</a></p><?php endif; ?>
    <h2>More from the knowledge center</h2>
    <ul>
      <?php foreach ($more as $m): ?>
      <li><a href="<?= SITE_URL ?>/knowledge/<?= e($m['slug']) ?>/"><?= e($m['title']) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
