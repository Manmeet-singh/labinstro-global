<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';

require_once __DIR__.'/includes/catalogue-connection.php';
if (in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true) && !catalogue_connect('db')) {
    error_log('Product page unavailable: MySQL connection limit (1040), slug=' .
        substr(rawurlencode(get('slug')),0,220));
    http_response_code(503);
    header('Retry-After: 120');
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=utf-8');
    exit('The catalogue is temporarily busy. Please try again in two minutes.');
}

$requestedSlug = get('slug');
$aliases = product_aliases();
$publicSlug = $aliases['public'][$requestedSlug] ?? $requestedSlug;
$slug = $aliases['stored'][$publicSlug] ?? $publicSlug;

$p = db_one(
    'SELECT
        p.*,
        c.name AS category_name,
        c.slug AS category_slug,
        s.name AS subcategory_name,
        s.slug AS subcategory_slug,
        ss.name AS sub_subcategory_name,
        ss.slug AS sub_subcategory_slug
     FROM products p
     JOIN categories c ON c.id = p.category_id
     LEFT JOIN subcategories s ON s.id = p.subcategory_id
     LEFT JOIN sub_subcategories ss ON ss.id = p.sub_subcategory_id
     WHERE p.slug = ? AND p.is_active = 1',
    [$slug]
);

if (!$p) {
    require_once __DIR__ . "/includes/legacy-catalogue.php";
    redirect_legacy_catalogue("product/".$requestedSlug);
    render_404();
}

if (isset($aliases['stored'][$publicSlug])) {
    $target = SITE_URL.'/product/'.$publicSlug.'/';
    if ($requestedSlug !== $publicSlug) {
        $query = $_GET;
        unset($query['slug'], $query['_route']);
        header('Location: '.$target.($query ? '?'.http_build_query($query) : ''), true, 301);
        exit;
    }
    $p['slug'] = $publicSlug;
    $p['canonical_url'] = $target;
}

// Consolidate public product URLs only after confirming the product exists.
if (in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)
    && parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) === '/product/'.$p['slug']) {
    $query = $_GET;
    unset($query['slug'], $query['_route']);
    header('Location: '.SITE_URL.'/product/'.rawurlencode($p['slug']).'/'.($query ? '?'.http_build_query($query) : ''), true, 301);
    exit;
}

// Imported instructions must never become relative canonical, OG or schema URLs.
$canonical = trim((string)$p['canonical_url']);
if (!filter_var($canonical, FILTER_VALIDATE_URL)
    || !in_array(strtolower((string)parse_url($canonical, PHP_URL_SCHEME)), ['http','https'], true)
    || stripos(rawurldecode($canonical), 'To be set to the final published HTTPS product page URL') !== false) {
    $canonical = rtrim(SITE_URL, '/').'/product/'.$p['slug'].'/';
}
$p['canonical_url'] = $canonical;

$gallery = db_all(
    'SELECT * FROM product_images WHERE product_id=? ORDER BY sort_order',
    [(int)$p['id']]
);

$gallery = array_values(array_filter($gallery, static fn($img) => product_photo_available($img['image'] ?? $img['image_path'] ?? null)));
if (!product_photo_available($p['main_image'])) {
    $p['main_image'] = $gallery[0]['image'] ?? $gallery[0]['image_path'] ?? '';
}
$related = db_all('SELECT * FROM products WHERE category_id=? AND is_active=1 AND id<>?
    ORDER BY (subcategory_id <=> ?) DESC, (sub_subcategory_id <=> ?) DESC,
        ABS(CAST(id AS SIGNED) - ?) ASC, is_featured DESC, id DESC LIMIT 4',
    [$p['category_id'],$p['id'],$p['subcategory_id'],$p['sub_subcategory_id'],(int)$p['id']]);
$catalogues = db_all('SELECT id,title,file_path FROM catalogues WHERE category_id=? AND is_active=1 ORDER BY sort_order', [$p['category_id']]);
// Link only published destination guides for this product's own category.
$destinations = db_all("SELECT co.name,co.slug AS country_slug,cc.slug
    FROM country_category_pages cc JOIN countries co ON co.id=cc.country_id
    WHERE cc.category_id=? AND cc.is_active=1 AND co.is_active=1
      AND cc.robots LIKE 'index%' AND co.robots LIKE 'index%'
      AND cc.slug<>'' AND co.slug<>''
    ORDER BY co.name,cc.slug", [(int)$p['category_id']]);

$identity = $p['name'];
if (trim((string)$p['product_code']) !== '' && stripos($identity,$p['product_code']) === false) {
    $identity .= ' ('.$p['product_code'].')';
}
$model = trim((string)($p['model'] ?? ''));
if ($model !== '' && mb_stripos($identity,$model) === false) {
    $identity .= ' – Model '.$model;
}
$buyingNotes = [
    'flexure-testing-machine-motorised' => [
        'Motorised Flexure Testing Machine for Concrete Beams',
        'For a concrete beam test, match the loading fixture and support span to your test method. Check that the verified force range covers your expected failure load.',
        'How do I specify the beam fixture?',
        'Send the beam cross-section, total length, support span and loading diagram. State whether the method requires centre-point or third-point loading. Ask for the loading rate range and roller dimensions.',
    ],
    'gauging-trowel' => [
        'Gauging Trowel for Mortar and Cement Paste',
        'When replacing a gauging trowel, measure the blade from heel to tip and record its widest point. The overall tool length includes the handle and can be misleading.',
        'What should I compare when ordering trowels for a laboratory?',
        'Compare blade dimensions and profile with the method used in your lab. Specify the blade material, handle preference and number of workstations. Include a photo beside a ruler for a replacement order.',
    ],
    'parallelogram-of-force-apparatus-lime-8200-121' => [
        'Parallelogram of Forces Apparatus for Physics Labs',
        'This teaching experiment compares the resultant of two forces with the force needed to balance them. Students record the directions and magnitudes and construct a vector diagram.',
        'What should a classroom set include?',
        'Check which pulleys, cords, hangers, masses and angle markings are included. State how many groups will work simultaneously and ask whether mounting hardware and spare cords are supplied.',
    ],
    'blaines-air-permeability-apparatus' => [
        'Blaine Air Permeability Apparatus for Cement Fineness',
        'The Blaine method estimates the specific surface of cement from the time air takes to pass through a prepared bed. It measures fineness indirectly and does not give a particle size distribution.',
        'What should I include in a Blaine apparatus quotation?',
        'Name the required method, such as ASTM C204 or EN 196-6. Ask which cell, plunger, perforated disc, filter papers and reference material are included. Request confirmation of the calibration documents available for the quoted model.',
    ],
    'rotary-sieve-shaker-rotap-liat-9003-18' => [
        'Rotary Sieve Shaker for Particle Size Analysis',
        'A rotary sieve shaker separates a sample into size fractions using stacked test sieves. If you already have sieves, measure the frame diameter and the total stack height including the pan and lid before selecting a shaker.',
        'How do I compare rotary sieve shaker quotations?',
        'List the frame diameter, number of sieves, sample mass and required motion. Confirm whether tapping is required by your method. Ask for separate prices for the drive unit, sieves, pan and lid, and specify the available power supply.',
    ],
];
$buyingNote = $buyingNotes[$p['slug']] ?? null;
$summary = excerpt($p['short_description'],160) ?: excerpt($p['description'],160);
if ($summary && mb_stripos($summary,$p['name']) === false) {
    $summary = excerpt($identity.' — '.$summary,160);
}
if (!$summary) {
    $summary = excerpt($identity.' · '.$p['category_name'].'. Request a price, specifications and delivery information from Labinstro Global.',160);
}
$p['meta_description'] = trim((string)$p['meta_description']) ?: ($buyingNote ? excerpt($buyingNote[1],160) : $summary);
$p['image_alt'] = trim((string)$p['image_alt']) ?: $identity;
$p['seo_title'] = trim((string)$p['seo_title']);
if ($buyingNote && in_array($p['seo_title'], ['', $p['name'], $p['name'].' | LABINSTRO GLOBAL'], true)) {
    $p['seo_title'] = $buyingNote[0].' | Labinstro Global';
}

$wa = whatsapp_link(
    'Inquiry for ' .
    $p['name'] .
    ' (' .
    $p['product_code'] .
    ') from ' .
    SITE_URL .
    '/product/' .
    $p['slug'] .
    '/'
);

$email = mail_inquiry_link(
    'Inquiry: ' . $p['name'] . ' ' . $p['product_code'],
    "Please quote:\n" .
    $p['name'] .
    "\nCode: " .
    $p['product_code'] .
    "\nQty:\nDestination:\n"
);


/**
 * Clean content pasted from Microsoft Word / rich text editors.
 *
 * Allows only useful formatting tags and removes:
 * - scripts
 * - styles
 * - Word comments
 * - XML
 * - inline style/class/id attributes
 * - javascript links/events
 */
function clean_product_html(?string $html): string
{
    $html = trim((string)$html);

    if ($html === '') {
        return '';
    }

    // Remove Word comments
    $html = preg_replace('/<!--.*?-->/s', '', $html) ?? $html;

    // Remove XML declarations
    $html = preg_replace('/<\?xml.*?\?>/si', '', $html) ?? $html;

    // Remove scripts completely
    $html = preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $html) ?? $html;

    // Remove styles completely
    $html = preg_replace('/<style\b[^>]*>.*?<\/style>/si', '', $html) ?? $html;

    // Remove iframe/object/embed
    $html = preg_replace('/<(iframe|object|embed)\b[^>]*>.*?<\/\1>/si', '', $html) ?? $html;

    // Remove self-closing dangerous tags
    $html = preg_replace(
        '/<(iframe|object|embed|form|input|button|textarea|select)[^>]*\/?>/si',
        '',
        $html
    ) ?? $html;

    // Allow useful formatting only
    $html = strip_tags(
        $html,
        '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><h5><table><thead><tbody><tr><th><td><a>'
    );

    // Remove all inline Word formatting and attributes
    $html = preg_replace(
        '/\s(class|style|id|lang|dir|width|height|align|valign)="[^"]*"/i',
        '',
        $html
    ) ?? $html;

    $html = preg_replace(
        "/\s(class|style|id|lang|dir|width|height|align|valign)='[^']*'/i",
        '',
        $html
    ) ?? $html;

    // Remove event handlers e.g. onclick
    $html = preg_replace('/\son\w+="[^"]*"/i', '', $html) ?? $html;
    $html = preg_replace("/\son\w+='[^']*'/i", '', $html) ?? $html;

    // Remove javascript links
    $html = preg_replace(
        '/href\s*=\s*["\']\s*javascript:[^"\']*["\']/i',
        'href="#"',
        $html
    ) ?? $html;

    // Remove empty Word spans remnants if any survived
    $html = preg_replace('/<p>\s*(&nbsp;|\s)*<\/p>/i', '', $html) ?? $html;

    // Convert repeated nbsp
    $html = str_replace('&nbsp;', ' ', $html);

    // If no HTML formatting exists, preserve line breaks
    if ($html === strip_tags($html)) {
        $html = nl2br(e($html));
    }

    return $html;
}


/**
 * Render image path if field contains only an image reference.
 */
function render_product_image_field(
    string $value,
    string $productName
): ?string {
    $value = trim($value);

    if ($value === '') {
        return null;
    }

    // [image:file.png]
    if (preg_match('/^\[image:(.+)\]$/i', $value, $m)) {
        $image = trim($m[1]);

        if (strpos($image, 'uploads/') !== 0) {
            $image = 'uploads/products/' . $image;
        }

        return '<img src="' .
            e(media_url($image)) .
            '" alt="' .
            e($productName) .
            '" style="max-width:100%;height:auto;display:block;margin:15px 0;" loading="lazy">';
    }

    // Plain image filename/path
    if (preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $value)) {
        $image = $value;

        if (strpos($image, 'uploads/') !== 0) {
            $image = 'uploads/products/' . $image;
        }

        return '<img src="' .
            e(media_url($image)) .
            '" alt="' .
            e($productName) .
            '" style="max-width:100%;height:auto;display:block;margin:15px 0;" loading="lazy">';
    }

    return null;
}


$meta = seo_meta([
    'title' => $p['seo_title']
        ?: ($identity . ' | LABINSTRO GLOBAL'),

    'description' => $p['meta_description']
        ?: excerpt(strip_tags((string)$p['short_description']), 160),

    'canonical' => $p['canonical_url']
        ?: (SITE_URL . '/product/' . $p['slug'] . '/'),

    'robots' => $p['robots'],

    'og_type' => 'product',

    'og_image' => $p['og_image']
        ?: $p['main_image'],

    'og_title' => $p['og_title']
        ?: $p['name'],

    'og_description' => $p['og_description']
        ?: $p['meta_description'],
]);

// This catalogue accepts quote requests. Product snippets require a genuine
// priced offer, review or aggregate rating, none of which this page publishes.
$schema = array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'ItemPage',
    'name' => $p['name'],
    'description' => $p['meta_description'],
    'identifier' => $p['product_code'],
    'url' => $p['canonical_url'] ?: SITE_URL.'/product/'.$p['slug'].'/',
    'image' => $p['main_image'] ? media_url($p['main_image']) : null,
]);
$extraHead = '<script type="application/ld+json">'.json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE).'</script>';

$questions = [
    'How do I request a price for '.$p['name'].'?' =>
        'Include '.$identity.', quantity, required specifications and delivery location in your quote request.',
    'How can I confirm the delivery cost?' =>
        'Provide the destination country, city and postal code or port. Ask for freight, packing and delivery terms in the written quote.'
];
if ($buyingNote) $questions = [$buyingNote[2]=>$buyingNote[3]] + $questions;
if ($p['slug'] === 'double-oblique-bore-burette-with-glass-stopcock-class-a') {
    $questions['What should I specify for a Class A double oblique bore burette?'] =
        'Include the capacity, graduation interval and required tolerance. Confirm the glass stopcock configuration against your existing apparatus. If you need an individual certificate, specify the documentation required before ordering.';
} elseif ($p['slug'] === 'automatic-zero-burette-with-overflow-cup-glass-three-way-stopcock-class-b') {
    $questions['Which components should I check for the Class B automatic zero burette?'] =
        'Specify the capacity and graduation interval. Ask whether the quote includes the reservoir, connecting tube and support stand, and check how the overflow cup and three-way stopcock connect to your setup.';
}
if (!empty($p['country_of_origin'])) {
    $questions['Where is this product made?'] = 'The listed country of origin is '.$p['country_of_origin'].'.';
}
$crumbs = [
    [
        'name' => 'Home',
        'url' => SITE_URL . '/'
    ],
    [
        'name' => $p['category_name'],
        'url' => SITE_URL . '/' . $p['category_slug'] . '/'
    ],
];

if (!empty($p['subcategory_name'])) {
    $crumbs[] = [
        'name' => $p['subcategory_name'],
        'url' => SITE_URL .
            '/' .
            $p['category_slug'] .
            '/' .
            $p['subcategory_slug'] .
            '/'
    ];
}

if (!empty($p['sub_subcategory_name'])) {
    $crumbs[] = [
        'name' => $p['sub_subcategory_name'],
        'url' => SITE_URL.'/'.$p['category_slug'].'/'.$p['subcategory_slug'].'/'.$p['sub_subcategory_slug'].'/'
    ];
}

$crumbs[] = [
    'name' => $p['name'], 'url' => $schema['url']
];

require __DIR__ . '/includes/header.php';
?>

<section class="section">

    <div class="container product-layout">

        <!-- LEFT SIDE: PRODUCT IMAGE -->
        <div>

            <style>
                @media (min-width: 761px) {
                    .container.product-layout {
                        grid-template-columns: minmax(0, 36fr) minmax(0, 64fr);
                    }
                    .product-layout .gallery-main { height: 370px; }
                }
                .product-layout > :first-child { min-width: 0; }
                /* Leave a separate row for Zoom, including on square photos. */
                .product-layout .gallery-main {
                    box-sizing: border-box;
                    padding: 12px 14px 54px;
                }
                .gallery-main #gallery-main {
                    width: 100% !important;
                    height: 100% !important;
                    object-fit: contain !important;
                    object-position: center;
                    transform: none;
                }
                .gallery-main button[aria-controls="gallery-main"] { bottom: 6px !important; }
            </style>
            <div class="gallery-main">

                <img
                    id="gallery-main" fetchpriority="high"
                    src="<?= e(media_url($p['main_image'])) ?>"
                    alt="<?= e($p['image_alt'] ?: $p['name']) ?>"
                    width="800"
                    height="600"
                >

            </div>


            <?php if (!empty($gallery)): ?>

                <div class="product-gallery-thumbs">

                    <?php foreach ($gallery as $position=>$img): ?>

                        <?php
                        $galleryImage = $img['image'] ?? $img['image_path'] ?? '';

                        if (!$galleryImage) {
                            continue;
                        }
                        ?>

                        <button
                            type="button"
                            class="gallery-thumb"
                            data-gallery-image="<?= e(media_url($galleryImage)) ?>"
                        >

                            <img
                                src="<?= e(listing_photo($galleryImage)) ?>"
                                alt="<?= e(trim((string)($img['alt_text'] ?? '')) ?: $p['image_alt'].' – photo '.($position+1)) ?>"
                                loading="lazy"
                            >

                        </button>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>


        <!-- RIGHT SIDE: PRODUCT DETAILS -->
        <div>

            <p class="product-card__code">

                <?= e($p['product_code']) ?>

                <?php if (!empty($p['model'])): ?>

                    | Model <?= e($p['model']) ?>

                <?php endif; ?>

            </p>


            <h1><?= e($p['name']) ?></h1>


            <!-- SHORT DESCRIPTION -->

            <?php

            $short = trim((string)$p['short_description']);

            $shortImage = render_product_image_field(
                $short,
                (string)$p['name']
            );

            ?>


            <?php if ($short !== ''): ?>

                <div class="product-short-description">

                    <?php if ($shortImage !== null): ?>

                        <?= $shortImage ?>

                    <?php else: ?>

                        <?= clean_product_html($short) ?>

                    <?php endif; ?>

                </div>

            <?php endif; ?>


            <?php if ($buyingNote): ?>
                <p><?= e($buyingNote[1]) ?></p>
                <p><a href="#product-questions">What to include in a quotation request</a></p>
            <?php endif; ?>

            <!-- PRODUCT META -->

            <table class="meta-table">

                <tr>

                    <th>Category</th>

                    <td>

                        <a href="<?= SITE_URL ?>/<?= e($p['category_slug']) ?>/">

                            <?= e($p['category_name']) ?>

                        </a>

                    </td>

                </tr>


                <?php if (!empty($p['subcategory_name'])): ?>

                    <tr>

                        <th>Subcategory</th>

                        <td>
                            <?= e($p['subcategory_name']) ?>
                        </td>

                    </tr>

                <?php endif; ?>


                <?php if (!empty($p['sub_subcategory_name'])): ?>

                    <tr>

                        <th>Sub-Sub Category</th>

                        <td>
                            <?= e($p['sub_subcategory_name']) ?>
                        </td>

                    </tr>

                <?php endif; ?>


                <?php if (!empty($p['country_of_origin'])): ?>

                    <tr>

                        <th>Country of origin</th>

                        <td>
                            <?= e($p['country_of_origin']) ?>
                        </td>

                    </tr>

                <?php endif; ?>


                <tr>

                    <th>OEM / private label</th>

                    <td>

                        <?= !empty($p['oem_available'])
                            ? 'Available on request'
                            : 'Standard branding' ?>

                    </td>

                </tr>


                <?php if (!empty($p['packaging_details'])): ?>

                    <tr>

                        <th>Packaging</th>

                        <td>

                            <?= nl2br(e((string)$p['packaging_details'])) ?>

                        </td>

                    </tr>

                <?php endif; ?>

            </table>


            <!-- PRODUCT ACTIONS -->

            <div class="product-actions">

                <form
                    method="post"
                    action="<?= SITE_URL ?>/rfq.php"
                    class="inline-form"
                >

                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="action"
                        value="add"
                    >

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= (int)$p['id'] ?>"
                    >

                    <button
                        class="btn btn-primary"
                        type="submit"
                    >
                        Add to RFQ
                    </button>

                </form>


                <a
                    class="btn btn-accent"
                    href="<?= SITE_URL ?>/request-quote.php?product=<?= (int)$p['id'] ?>"
                >
                    Request Price
                </a>
                <a class="btn btn-outline" href="<?= SITE_URL ?>/shipping.php">International shipping</a>


                <?php if (preg_match('~^https://wa.me/[0-9]{7,15}[?]~',$wa)): ?>
                <a
                    class="btn btn-outline"
                    href="<?= e($wa) ?>"
                    target="_blank"
                    rel="noopener"
                >
                    WhatsApp Inquiry
                </a>
                <?php endif; ?>
                <a class="btn btn-outline" href="<?= SITE_URL ?>/product-sheet.php?id=<?= (int)$p['id'] ?>">Compare / Save PDF</a>
                <?php foreach ($catalogues as $pdf):
                    if (!$pdf['file_path'] || !is_file(ROOT_PATH.'/'.ltrim($pdf['file_path'],'/'))) continue; ?>
                    <a class="btn btn-outline" href="<?= SITE_URL ?>/download-catalogue.php?id=<?= (int)$pdf['id'] ?>">Catalogue PDF · <?= e($pdf['title']) ?></a>
                <?php endforeach; ?>


                <a
                    class="btn btn-outline"
                    href="<?= e($email) ?>"
                >
                    Email Inquiry
                </a>

            </div>

        </div>

    </div>


    <!-- PRODUCT INFORMATION TABS -->

    <div class="container">

        <div class="tabs" data-tabs>

            <button
                type="button"
                class="active"
                data-tab="tab-desc"
            >
                Description
            </button>

            <button
                type="button"
                data-tab="tab-feat"
            >
                Key features
            </button>

            <button
                type="button"
                data-tab="tab-spec"
            >
                Technical specifications
            </button>

            <button
                type="button"
                data-tab="tab-app"
            >
                Applications
            </button>

            <button
                type="button"
                data-tab="tab-mod"
            >
                Available models
            </button>

            <button
                type="button"
                data-tab="tab-acc"
            >
                Accessories
            </button>

        </div>


        <!-- DESCRIPTION -->

        <div
            id="tab-desc"
            class="tab-panel active prose"
        >

            <?php

            $desc = trim((string)$p['description']);

            if ($desc !== '') {

                $descImage = render_product_image_field(
                    $desc,
                    (string)$p['name']
                );

                if ($descImage !== null) {

                    echo $descImage;

                } else {

                    echo clean_product_html($desc);

                }

            }

            ?>

        </div>


        <!-- FEATURES -->

        <div
            id="tab-feat"
            class="tab-panel prose"
        >

            <?php if (!empty($p['features'])): ?>

                <?= nl2li((string)$p['features']) ?>

            <?php endif; ?>

        </div>


        <!-- SPECIFICATIONS -->

        <div
            id="tab-spec"
            class="tab-panel prose"
        >

            <?php if (!empty($p['specifications'])): ?>

                <?= nl2li((string)$p['specifications']) ?>

            <?php endif; ?>

        </div>


        <!-- APPLICATIONS -->

        <div
            id="tab-app"
            class="tab-panel prose"
        >

            <?php if (!empty($p['applications'])): ?>

                <?= nl2li((string)$p['applications']) ?>

            <?php endif; ?>

        </div>


        <!-- AVAILABLE MODELS -->

        <div
            id="tab-mod"
            class="tab-panel prose"
        >

            <?php if (!empty($p['available_models'])): ?>

                <?= nl2li((string)$p['available_models']) ?>

            <?php endif; ?>

        </div>


        <!-- ACCESSORIES -->

        <div
            id="tab-acc"
            class="tab-panel prose"
        >

            <?php if (!empty($p['accessories'])): ?>

                <?= nl2li((string)$p['accessories']) ?>

            <?php endif; ?>

        </div>


        <section class="prose" aria-labelledby="product-questions">
            <?php if (in_array($p['slug'], ['rotary-sieve-shaker-rotap-liat-9003-18','blaines-air-permeability-apparatus','flexure-testing-machine-motorised'], true)): ?>
            <?php require_once __DIR__.'/includes/buyer-articles.php';
            foreach (buyer_articles() as $articleSlug=>$article):
                if (($article['product'] ?? '') !== $p['slug']) continue; ?>
                <p><a href="<?= e(SITE_URL.'/knowledge/'.$articleSlug.'/') ?>"><?= e($article['title']) ?></a></p>
            <?php endforeach; endif; ?>
            <h2 id="product-questions">Frequently asked questions</h2>
            <?php foreach ($questions as $question=>$answer): ?>
                <details>
                    <summary><?= e($question) ?></summary>
                    <p><?= e($answer) ?></p>
                </details>
            <?php endforeach; ?>
            <?php if ($destinations): ?>
            <details>
                <summary>Where can I find country information for <?= e($p['category_name']) ?>?</summary>
                <ul>
                <?php foreach ($destinations as $destination): ?>
                    <li><a href="<?= e(SITE_URL.'/'.rawurlencode($destination['country_slug']).'/'.rawurlencode($destination['slug']).'/') ?>"><?= e($destination['name']) ?></a></li>
                <?php endforeach; ?>
                </ul>
            </details>
            <?php endif; ?>
            <p><a href="<?= SITE_URL ?>/request-quote.php?product=<?= (int)$p['id'] ?>">Request a quote</a>
             · <a href="<?= SITE_URL ?>/contact/?subject=<?= rawurlencode($identity) ?>">Ask about this product</a>
             · <a href="<?= SITE_URL ?>/shipping.php">Shipping and customs</a>
             · <a href="<?= SITE_URL ?>/worldwide.php">Browse export destinations</a></p>
        </section>

        <!-- RELATED PRODUCTS -->

        <?php if (!empty($related)): ?>

            <h2 style="margin-top:40px;">
                Related products
            </h2>

            <div class="product-grid">

                <?php foreach ($related as $r): ?>

                    <?= product_card($r) ?>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

</section>


<script>

document.addEventListener('DOMContentLoaded', function () {

    /*
     * Gallery image switching
     */

    const mainImage = document.getElementById('gallery-main');

    document
        .querySelectorAll('[data-gallery-image]')
        .forEach(function (button) {

            button.addEventListener('click', function () {

                const image = this.getAttribute('data-gallery-image');

                if (mainImage && image) {
                    mainImage.src = image;
                    const thumbnail = this.querySelector('img');
                    if (thumbnail) mainImage.alt = thumbnail.alt;
                }

            });

        });


    /*
     * Disable right-click on main product image
     */

    document.addEventListener('contextmenu', function (e) {

        if (e.target.closest('.gallery-main')) {
            e.preventDefault();
        }

    });


    /*
     * Disable image dragging
     */

    document.addEventListener('dragstart', function (e) {

        if (e.target.closest('.gallery-main')) {
            e.preventDefault();
        }

    });

});

</script>


<?php require __DIR__ . '/includes/footer.php'; ?>