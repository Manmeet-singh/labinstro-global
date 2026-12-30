<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';

$meta = seo_meta([
    'title' => 'Product Catalogue | LABINSTRO GLOBAL',
    'description' => 'B2B catalogue of scientific equipment, laboratory equipment, hospital equipment, testing equipment, laboratory glassware, medical equipment, research instruments, educational equipment, laboratory furniture and general laboratory supplies.',
    'canonical' => SITE_URL . '/products.php',
]);

$crumbs = [
    [
        'name' => 'Home',
        'url'  => SITE_URL . '/'
    ],
    [
        'name' => 'Products'
    ]
];

require __DIR__ . '/includes/header.php';
?>

<!-- PAGE HERO -->
<section class="page-hero">
    <div class="container">

        <h1>Product Catalogue</h1>

        <p>
            Browse our scientific, laboratory, hospital, medical,
            educational and testing equipment by category.
            Use Request Price and Add to RFQ — this is a B2B export catalogue,
            not a retail checkout.
        </p>

        <form
            class="header-search"
            action="<?= SITE_URL ?>/search.php"
            method="get"
            style="margin-top:16px;"
        >

            <input
                type="search" aria-label="Search catalogue"
                name="q"
                placeholder="Search Scientific Products..."
                required
            >

            <button type="submit">
                Search
            </button>

        </form>

    </div>
</section>


<!-- PRODUCT CATEGORIES -->
<section class="section">
    <div class="container">

        <h2 class="sr-only">Product categories</h2>
        <div class="cat-grid">

            <?php foreach ($navCats as $c): ?>

                <?php $subs = array_slice($c['subcategories'] ?? [], 0, 6); ?>

                <article class="cat-card">

                    <h3>

                        <a href="<?= SITE_URL ?>/<?= e($c['slug']) ?>/">

                            <?= e($c['name']) ?>

                        </a>

                    </h3>


                    <?php if (!empty($c['short_description'])): ?>

                        <p>

                            <?= e($c['short_description']) ?>

                        </p>

                    <?php endif; ?>


                    <?php if (!empty($subs)): ?>

                        <ul>

                            <?php foreach ($subs as $s): ?>

                                <li>

                                    <a href="<?= SITE_URL ?>/<?= e($c['slug']) ?>/<?= e($s['slug']) ?>/">

                                        <?= e($s['name']) ?>

                                    </a>

                                </li>

                            <?php endforeach; ?>

                        </ul>

                    <?php endif; ?>


                    <a href="<?= SITE_URL ?>/<?= e($c['slug']) ?>/">

                        View Products

                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    </div>
</section>


<!-- WORLDWIDE SEO SECTION -->
<section class="section worldwide-seo">

    <div class="container">

        <div
            style="
                max-width:1100px;
                margin:0 auto;
                text-align:center;
            "
        >

            <h2>
                Worldwide Scientific, Laboratory, Medical & Testing Equipment Supplier
            </h2>

            <p
                style="
                    line-height:1.8;
                    margin-top:15px;
                "
            >
                Scientific, Laboratory, Hospital & Testing Equipment,
                Laboratory Glassware, Medical Equipment, Research Instruments,
                Educational Equipment, Laboratory Furniture &
                General Laboratory Supplies —
                Manufacturer, Supplier & Exporter in
                UAE, Saudi Arabia, Qatar, Oman, Kuwait, Bahrain,
                USA, UK, Canada, Australia, Europe, Africa,
                Asia & Worldwide.
            </p>

        </div>

    </div>

</section>


<?php require __DIR__ . '/includes/footer.php'; ?>
