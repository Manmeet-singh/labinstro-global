<?php
declare(strict_types=1);

/** @var array $category */
/** @var array|null $subcategory */

$pageNum = max(1, (int)get('page', '1'));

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

    $items = db_all(
        'SELECT *
         FROM products
         WHERE is_active = 1
         AND category_id = ?
         ORDER BY sort_order, name
         LIMIT ' . (int)$pg['per'] . '
         OFFSET ' . (int)$pg['offset'],
        [(int)$category['id']]
    );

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

$subs = db_all(
    'SELECT *
     FROM subcategories
     WHERE category_id = ?
     AND is_active = 1
     ORDER BY sort_order, name',
    [(int)$category['id']]
);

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
$guide = $guides[substr($base, strlen(SITE_URL) + 1)] ?? null;
if ($guide) {
    $source = $subSubcategory ?? $subcategory ?? $category;
    if (trim((string)($source['seo_title'] ?? '')) === '') $title = $guide[0];
    if (trim((string)($source['meta_description'] ?? '')) === '') $desc = $guide[1];
}
if ($pageNum > 1) {
    $canonical = $base . '?page=' . $pageNum;
    $title .= ' | Page ' . $pageNum;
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
                <a href="<?= SITE_URL ?>/request-quote.php">
                    Request a quote
                </a>
                with your specification.
            </p>

        <?php else: ?>

            <!-- IMPORTANT:
                 product-grid class CSS ke saath match karti hai
            -->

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


        <!-- Subcategory links -->

        <?php if (!empty($subs)): ?>

            <div
                class="flag-list"
                style="margin-top:16px"
            >

                <?php foreach ($subs as $s): ?>

                    <a href="<?= SITE_URL ?>/<?= e($category['slug']) ?>/<?= e($s['slug']) ?>/">

                        <?= e($s['name']) ?>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

</section>


<!-- =========================================
     CATEGORY PRODUCTS
========================================= -->

<section class="section">

    <div class="container">

        <?php if (empty($items)): ?>

            <p>
                No products are listed in this category yet.
                <a href="<?= SITE_URL ?>/request-quote.php">
                    Request a quote
                </a>
                with your specification.
            </p>

        <?php else: ?>


            <div class="product-grid">

                <?php foreach ($items as $p): ?>

                    <?= product_card($p) ?>

                <?php endforeach; ?>

            </div>


            <!-- Pagination -->

            <?php if (!empty($pg)): ?>

                <?= pagination_html($pg, $base) ?>

            <?php endif; ?>


        <?php endif; ?>

    </div>

</section>


<?php endif; ?>


<?php
/* =========================================
   FOOTER
========================================= */

if ($guide && $pageNum === 1): ?>
<section class="section section-muted">
  <div class="container prose">
    <h2>Choosing <?= e($h1) ?></h2>
    <p><?= e($guide[2]) ?></p>
    <a href="<?= e(SITE_URL) ?>/request-quote.php">Request a quotation for <?= e($h1) ?></a>
  </div>
</section>
<?php endif;
require ROOT_PATH . '/includes/footer.php';
?>