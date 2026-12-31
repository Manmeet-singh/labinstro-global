<?php
declare(strict_types=1);

/** @var array $category */
/** @var array|null $subcategory */

$pageNum = max(1, (int)get('page', '1'));

$subs = db_all(
    'SELECT *
     FROM subcategories
     WHERE category_id = ?
     AND is_active = 1
     ORDER BY sort_order, name',
    [(int)$category['id']]
);

/* =========================================
   SUBCATEGORY PAGE
========================================= */

if ($subcategory) {

    $filter = 'is_active = 1 AND subcategory_id = ?';
    $params = [(int)$subcategory['id']];
    if (!empty($subSubcategory)) {
        $filter .= ' AND category_id = ? AND sub_subcategory_id = ?';
        $params[] = (int)$category['id'];
        $params[] = (int)$subSubcategory['id'];
    }
    $totalRow = db_one("SELECT COUNT(*) c FROM products WHERE $filter", $params);
    $total = (int)$totalRow['c'];
    $pg = paginate($total, $pageNum, 12);
    $items = db_all(
        "SELECT * FROM products WHERE $filter ORDER BY sort_order, name, id"
        . ' LIMIT ' . (int)$pg['per'] . ' OFFSET ' . (int)$pg['offset'],
        $params
    );

    $h1 = (string)$subcategory['name'];

    $intro = !empty($subcategory['description'])
        ? $subcategory['description']
        : ($category['short_description'] ?? '');

    $title = !empty($subcategory['seo_title'])
        ? $subcategory['seo_title']
        : ($subcategory['name'] . ' | LABINSTRO GLOBAL');

    $desc = !empty($subcategory['meta_description'])
        ? $subcategory['meta_description']
        : excerpt((string)$intro, 160);

    $canonical = !empty($subcategory['canonical_url'])
        ? $subcategory['canonical_url']
        : (
            SITE_URL . '/' .
            $category['slug'] . '/' .
            $subcategory['slug'] . '/'
        );

    $robots = !empty($subcategory['robots'])
        ? $subcategory['robots']
        : 'index,follow';

    $crumbs = [
        [
            'name' => 'Home',
            'url'  => SITE_URL . '/'
        ],
        [
            'name' => $category['name'],
            'url'  => SITE_URL . '/' . $category['slug'] . '/'
        ],
        [
            'name' => $subcategory['name']
        ],
    ];

    $base =
        SITE_URL . '/' .
        $category['slug'] . '/' .
        $subcategory['slug'] . '/';

    if (!empty($subSubcategory)) {
        $crumbs[2]['url'] = $base;
        $h1 = $subSubcategory['name'];
        $crumbs[] = ['name' => $h1];
        $base .= $subSubcategory['slug'] . '/';
        $canonical = $base;
        $title = $h1 . ' | LABINSTRO GLOBAL';
        $intro = $subSubcategory['description'] ?? '';
        $desc = excerpt($intro ?: $h1, 160);
        $robots = $total ? 'index,follow' : 'noindex,follow';
    }

}

/* =========================================
   MAIN CATEGORY PAGE
========================================= */

else {

    $totalRow = db_one(
        'SELECT COUNT(*) c
         FROM products
         WHERE is_active = 1
         AND category_id = ?',
        [(int)$category['id']]
    );

    $total = (int)($totalRow['c'] ?? 0);

    $pg = paginate($total, $pageNum, 12);

    $showProducts = !$subs || $pageNum > 1 || get('view') === 'products';
    $items = $showProducts ? db_all(
        'SELECT * FROM products
         WHERE is_active = 1 AND category_id = ?
         ORDER BY sort_order, name, id
         LIMIT ' . (int)$pg['per'] . ' OFFSET ' . (int)$pg['offset'],
        [(int)$category['id']]
    ) : [];

    $h1 = (string)$category['name'];

    $intro = !empty($category['description'])
        ? $category['description']
        : ($category['short_description'] ?? '');

    $title = !empty($category['seo_title'])
        ? $category['seo_title']
        : ($category['name'] . ' | LABINSTRO GLOBAL');

    $desc = !empty($category['meta_description'])
        ? $category['meta_description']
        : excerpt((string)$intro, 160);

    $canonical = !empty($category['canonical_url'])
        ? $category['canonical_url']
        : (
            SITE_URL . '/' .
            $category['slug'] . '/'
        );

    $robots = !empty($category['robots'])
        ? $category['robots']
        : 'index,follow';

    $crumbs = [
        [
            'name' => 'Home',
            'url'  => SITE_URL . '/'
        ],
        [
            'name' => 'Products',
            'url'  => SITE_URL . '/products.php'
        ],
        [
            'name' => $category['name']
        ],
    ];

    $base =
        SITE_URL . '/' .
        $category['slug'] . '/';
}

/* =========================================
   SUBCATEGORIES
========================================= */

/* Related subcategories */

$relatedSubs = [];

if ($subcategory) {

    foreach ($subs as $s) {

        if ((int)$s['id'] !== (int)$subcategory['id']) {
            $relatedSubs[] = $s;
        }
    }
}

/* =========================================
   SEO
========================================= */

if ($pageNum > $pg['pages']) {
    render_404();
}
$guides = require ROOT_PATH . '/includes/catalogue-guides.php';
$guidePath = substr($base, strlen(SITE_URL) + 1);
$guide = $guides[$guidePath] ?? null;
if ($guide) {
    $source = $subSubcategory ?? $subcategory ?? $category;
    if (trim((string)($source['seo_title'] ?? '')) === '') $title = $guide[0];
    if (trim((string)($source['meta_description'] ?? '')) === '') $desc = $guide[1];
}
// Disambiguate matching range names without overriding custom catalogue copy.
if ($subcategory && empty($subSubcategory) && !$guide) {
    if ($title === $h1.' | LABINSTRO GLOBAL') {
        $title = $h1.' | '.$category['name'].' | LABINSTRO GLOBAL';
    }
    if (!$desc || strcasecmp($desc, 'Request pricing for '.$h1.' from LABINSTRO GLOBAL.') === 0) {
        $desc = excerpt($category['name'].' — '.$h1.'. Compare available models and request a quote with quantities and delivery details.',160);
    }
}
if (!$subcategory && $subs && $showProducts && $pageNum === 1) {
    $canonical = $base . '?view=products';
    $title = 'All Products | ' . $title;
}
if ($pageNum > 1) {
    $canonical = $base . '?page=' . $pageNum;
    $title .= ' | Page ' . $pageNum;
    $desc = excerpt($h1.' page '.$pageNum.' — '.implode(', ', array_column($items, 'name')), 160);
}

$meta = seo_meta([
    'title'       => $title,
    'description' => $desc,
    'canonical'   => $canonical,
    'robots'      => $robots,
]);

/* =========================================
   HEADER
========================================= */

require ROOT_PATH . '/includes/header.php';
?>


<?php if ($subcategory): ?>


<!-- =========================================
     SUBCATEGORY HERO
========================================= -->

<section class="page-hero subcategory-hero">

    <div class="container">

        <h1><?= e($h1) ?></h1>

    </div>

</section>


<!-- =========================================
     SUBCATEGORY PRODUCTS
========================================= -->

<section class="section subcategory-products">

    <div class="container">

        <?php if (empty($items)): ?>

            <p>
                No products are listed in this category yet.
                <a href="<?= e(SITE_URL) ?>/request-quote.php<?= $guide ? '?range='.rawurlencode($guidePath) : '' ?>">
                    Request a quote
                </a>
                with your specification.
            </p>

        <?php else: ?>

            <!-- IMPORTANT:
                 product-grid class CSS ke saath match karti hai
            -->

            <h2 class="sr-only">Products in <?= e($h1) ?></h2>
            <div class="product-grid">

                <?php foreach ($items as $p): ?>

                    <?= product_card(
                        $p,
                        [
                            'enquiry_label' => 'Enquiry'
                        ]
                    ) ?>

                <?php endforeach; ?>

            </div>


            <!-- Pagination -->

            <?php if (!empty($pg)): ?>

                <?= pagination_html($pg, $base) ?>

            <?php endif; ?>


        <?php endif; ?>

    </div>

</section>


<!-- =========================================
     SUBCATEGORY DESCRIPTION
========================================= -->

<?php if (trim((string)$intro) !== ''): ?>

<section class="section section-muted subcategory-content">

    <div class="container">

        <div class="prose subcategory-description">

            <?= function_exists('render_markdown') ? render_markdown((string)$intro) : nl2br(e(strip_tags((string)$intro))) ?>

        </div>

    </div>

</section>

<?php endif; ?>


<!-- =========================================
     RELATED CATEGORIES
========================================= -->

<?php if (!empty($relatedSubs)): ?>

<section class="section related-categories">

    <div class="container">

        <h2>Related Categories</h2>

        <div class="flag-list">

            <?php foreach ($relatedSubs as $s): ?>

                <a href="<?= SITE_URL ?>/<?= e($category['slug']) ?>/<?= e($s['slug']) ?>/">

                    <?= e($s['name']) ?>

                </a>

            <?php endforeach; ?>

        </div>

    </div>

</section>

<?php endif; ?>


<?php else: ?>


<!-- =========================================
     CATEGORY HERO
========================================= -->

<section class="page-hero">

    <div class="container">

        <h1><?= e($h1) ?></h1>


        <?php if (trim(strip_tags((string)$intro)) !== ''): ?>

            <p>
                <?= e(strip_tags((string)$intro)) ?>
            </p>

        <?php endif; ?>


        <?php if ($subs): ?>
            <style>
              .catalogue-switch{display:flex;flex-wrap:wrap;gap:6px;margin:22px 0 0}
              .catalogue-switch a,.catalogue-options a{display:flex;align-items:center;border:1px solid #cfdeea;border-radius:6px;background:#fff;color:#082c49;font-weight:600;text-decoration:none;min-height:46px;padding:10px 16px}
              .catalogue-switch a[aria-current=page]{background:#0b5088;color:white;border-color:#0b5088}
              .catalogue-options{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,255px),1fr));gap:12px;margin-top:20px}
              .catalogue-options a{justify-content:space-between;gap:12px;min-height:66px;overflow-wrap:anywhere}
              .catalogue-options span{color:#0b609d;font-size:20px}
              .catalogue-options a:hover,.catalogue-switch a:not([aria-current]):hover{background:#edf6ff;border-color:#0b5088}
            </style>
            <nav class="catalogue-switch" aria-label="Browse <?= e($h1) ?>">
                <a href="<?= e($base) ?>"<?= !$showProducts ? ' aria-current="page"' : '' ?>>Categories (<?= count($subs) ?>)</a>
                <a href="<?= e($base) ?>?view=products"<?= $showProducts ? ' aria-current="page"' : '' ?>>All Products (<?= $total ?>)</a>
            </nav>
            <?php if (!$showProducts): ?>
                <nav class="catalogue-options" aria-label="Subcategories">
                    <?php foreach ($subs as $s): ?>
                        <a href="<?= e($base . $s['slug'] . '/') ?>"><?= e($s['name']) ?><span aria-hidden="true">→</span></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

    </div>

</section>


<!-- =========================================
     CATEGORY PRODUCTS
========================================= -->

<?php if ($showProducts): ?>

<section class="section">

    <div class="container">

        <?php if (empty($items)): ?>

            <p>
                No products are listed in this category yet.
                <a href="<?= e(SITE_URL) ?>/request-quote.php<?= $guide ? '?range='.rawurlencode($guidePath) : '' ?>">
                    Request a quote
                </a>
                with your specification.
            </p>

        <?php else: ?>


            <h2 class="sr-only">Products in <?= e($h1) ?></h2>
            <div class="product-grid">

                <?php foreach ($items as $p): ?>

                    <?= product_card($p) ?>

                <?php endforeach; ?>

            </div>


            <!-- Pagination -->

            <?php if (!empty($pg)): ?>

                <?= pagination_html($pg, $base, $subs ? $base . '?view=products' : $base) ?>

            <?php endif; ?>


        <?php endif; ?>

    </div>

</section>
<?php endif; ?>


<?php endif; ?>


<?php
/* =========================================
   FOOTER
========================================= */

if ($pageNum === 1):
    require_once ROOT_PATH . '/includes/buyer-articles.php';
    foreach (buyer_articles() as $readingSlug => $reading):
        if ($reading['range'] !== $guidePath) continue; ?>
    <aside class="container prose">
        <p>Buying guide &mdash; <a href="<?= e(SITE_URL.'/knowledge/'.$readingSlug.'/') ?>"><?= e($reading['title']) ?></a></p>
    </aside>
    <?php endforeach;
endif;

if ($guide && $pageNum === 1): ?>
<section class="section section-muted">
  <div class="container prose">
    <h2>Choosing <?= e($h1) ?></h2>
    <p><?= e($guide[2]) ?></p>
    <a href="<?= e(SITE_URL) ?>/request-quote.php?range=<?= rawurlencode($guidePath) ?>">Request a quotation for <?= e($h1) ?></a>
  </div>
</section>
<?php endif;
require ROOT_PATH . '/includes/footer.php';
?>