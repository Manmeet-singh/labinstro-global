<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/catalogue-connection.php';

header('Content-Type: application/xml; charset=UTF-8');

function url_el(string $loc, string $freq = 'weekly', string $pri = '0.6', ?string $updated = null, array $photos = []): string
{
    $mod = '';
    if ($updated && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}/',$updated)) {
        $date = substr($updated,0,10);
        [$y,$m,$d] = array_map('intval',explode('-',$date));
        if (checkdate($m,$d,$y) && $date<=gmdate('Y-m-d')) {
            $mod = "    <lastmod>{$date}</lastmod>\n";
        }
    }

    $images = '';
    $seen = [];
    foreach ($photos as $photo) {
        $path = trim((string)$photo);
        if (!$path || stripos($path,'placeholder') !== false || !product_photo_available($path)) continue;
        $image = str_replace(' ', '%20', media_url($path));
        if (!filter_var($image,FILTER_VALIDATE_URL) || !preg_match('~^https?://~i',$image) || isset($seen[$image])) continue;
        $seen[$image] = true;
        $images .= '    <image:image><image:loc>'.htmlspecialchars($image, ENT_XML1 | ENT_SUBSTITUTE)."</image:loc></image:image>\n";
        if (count($seen) >= 1000) break;
    }
    return "  <url>\n"
        . "    <loc>" . htmlspecialchars($loc, ENT_XML1) . "</loc>\n"
        . $mod . $images
        . "    <changefreq>{$freq}</changefreq>\n"
        . "    <priority>{$pri}</priority>\n"
        . "  </url>\n";
}

// Older catalogue tables may not have a modification timestamp.
// Only retry a missing-column error, keeping the original visibility filters.
function sitemap_rows(string $dateColumn, string $query): array
{
    try {
        return db_all(str_replace('{date}', $dateColumn, $query));
    } catch (PDOException $error) {
        if ((int)($error->errorInfo[1] ?? 0) !== 1054) {
            throw $error;
        }
        return db_all(str_replace('{date}', 'NULL AS updated_at', $query));
    }
}

try {
    if (!catalogue_connect('db')) {
        throw new RuntimeException('Database busy');
    }
    echo sitemap_xml();
} catch (Throwable $error) {
    error_log('Sitemap generation failed: ' . $error->getMessage());
    http_response_code(503);
    header('Retry-After: 300');
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Sitemap temporarily unavailable';
}

function sitemap_xml(): string
{
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

    $xml .= url_el(SITE_URL . '/', 'daily', '1.0');
    $xml .= url_el(SITE_URL . "/shipping.php");
    $xml .= url_el(SITE_URL . "/shipping-hi.php");

    foreach (sitemap_rows("updated_at", "SELECT slug, {date} FROM pages WHERE is_active=1 AND robots LIKE 'index%'") as $r) {
        $xml .= url_el(SITE_URL . '/' . $r['slug'] . '/', updated: $r['updated_at']);
    }

    foreach (sitemap_rows("updated_at", "SELECT slug, {date} FROM categories WHERE is_active=1 AND robots LIKE 'index%'") as $r) {
        $xml .= url_el(SITE_URL . '/' . $r['slug'] . '/', 'weekly', '0.8', updated: $r['updated_at']);
    }

    foreach (sitemap_rows("s.updated_at", "SELECT s.slug, {date}, c.slug cs
                     FROM subcategories s
                     JOIN categories c ON c.id=s.category_id
                     WHERE s.is_active=1
                     AND c.is_active=1
                     AND s.robots LIKE 'index%'") as $r) {

        $xml .= url_el(
            SITE_URL . '/' . $r['cs'] . '/' . $r['slug'] . '/', updated: $r['updated_at']);
    }

    foreach (sitemap_rows("t.updated_at", "SELECT t.slug, {date}, s.slug AS parent, c.slug AS category
        FROM sub_subcategories t JOIN subcategories s ON s.id=t.subcategory_id AND s.category_id=t.category_id
        JOIN categories c ON c.id=t.category_id
        WHERE c.is_active=1 AND s.is_active=1 AND t.is_active=1 AND t.slug<>'' AND EXISTS (SELECT 1 FROM products p WHERE p.category_id=c.id AND p.subcategory_id=s.id AND p.sub_subcategory_id=t.id AND p.is_active=1)") as $r) {
        $xml .= url_el(SITE_URL.'/'.$r['category'].'/'.$r['parent'].'/'.$r['slug'].'/', updated: $r['updated_at']);
    }

    $products = sitemap_rows("p.updated_at", "SELECT p.id,p.main_image,p.slug, p.canonical_url, {date} FROM products p
            JOIN categories c ON c.id=p.category_id
            WHERE p.is_active=1 AND p.slug<>'' AND p.robots LIKE 'index%'");
    $gallery = [];
    foreach (db_all("SELECT i.* FROM product_images i JOIN products p ON p.id=i.product_id
        WHERE p.is_active=1 AND p.robots LIKE 'index%' ORDER BY i.product_id,i.sort_order") as $image) {
        $gallery[$image['product_id']][] = $image['image'] ?? $image['image_path'] ?? '';
    }
    $productSlugs = [];
    $listedProducts = [];
    foreach ($products as $row) {
        $slug = public_product_slug($row['slug']);
        $self = SITE_URL.'/product/'.$slug;
        $preferred = trim((string)$row['canonical_url']);
        // Do not drop both pages if catalogue editors set circular canonicals.
        if ($slug !== $row['slug'] || $preferred === '' || rtrim($preferred, '/') === $self) {
            $productSlugs[$slug] = true;
        }
    }
    foreach ($products as $r) {
        $public = public_product_slug($r['slug']);
        $url = SITE_URL.'/product/'.$public.'/';
        // Avoid listing aliases and duplicate rows. Keep the preferred page itself.
        if (isset($listedProducts[$url])) continue;
        $canonical = trim((string)$r['canonical_url']);
        if ($public === $r['slug'] && str_starts_with($canonical, SITE_URL.'/product/')
            && preg_match('~^([a-zA-Z0-9_-]+)/?$~D', substr($canonical, strlen(SITE_URL.'/product/')), $match)
            && $match[1] !== $public && isset($productSlugs[$match[1]])) continue;
        $listedProducts[$url] = true;
        $xml .= url_el(
            $url,
            'weekly',
            '0.8', updated: $r['updated_at'], photos: array_merge([$r['main_image']], $gallery[$r['id']] ?? []));
    }

    require_once __DIR__.'/includes/buyer-articles.php';
    $articles = buyer_articles();
    if ($articles || db_one('SELECT id FROM blogs WHERE is_published=1 LIMIT 1')) {
        $xml .= url_el(SITE_URL.'/blog.php', 'weekly');
    }
    foreach ($articles as $key=>$article) {
        $xml .= url_el(SITE_URL.'/knowledge/'.$key.'/','monthly');
    }
    foreach (sitemap_rows("updated_at", "SELECT slug, {date} FROM blogs WHERE is_published=1 AND robots LIKE 'index%'") as $r) {
        $xml .= url_el(
            SITE_URL . '/knowledge/' . $r['slug'] . '/',
            'weekly',
            '0.6', updated: $r['updated_at']);
    }

    $uaeCities = [];
    foreach (sitemap_rows("updated_at", "SELECT slug, {date} FROM countries WHERE is_active=1 AND robots LIKE 'index%'") as $r) {
        $xml .= url_el(
            SITE_URL . '/' . $r['slug'] . '/',
            'weekly',
            '0.7', updated: $r['updated_at']);
        if ($r['slug'] === 'uae') {
            $uaeCities = require __DIR__.'/includes/uae-cities.php';
        }
    }

    foreach (sitemap_rows("updated_at", "SELECT slug, {date} FROM regions WHERE is_active=1 AND robots LIKE 'index%'") as $r) {
        $xml .= url_el(
            SITE_URL . '/' . $r['slug'] . '/',
            'monthly',
            '0.6', updated: $r['updated_at']);
    }

    foreach (sitemap_rows("cc.updated_at", "SELECT cc.slug, {date}, co.slug cs
                     FROM country_category_pages cc
                     JOIN countries co ON co.id=cc.country_id
                     WHERE cc.is_active=1 AND co.is_active=1
                     AND cc.robots LIKE 'index%'") as $r) {

        $xml .= url_el(
            SITE_URL . '/' . $r['cs'] . '/' . $r['slug'] . '/',
            'weekly',
            '0.6', updated: $r['updated_at']);
    }

    if ($uaeCities) {
        foreach (db_all("SELECT cc.slug FROM country_category_pages cc JOIN countries co ON co.id=cc.country_id WHERE co.slug='uae' AND cc.is_active=1") as $existing) {
            unset($uaeCities[$existing['slug']]);
        }
        foreach ($uaeCities as $slug => $city) {
            $xml .= url_el(SITE_URL.'/uae/'.$slug.'/', 'monthly');
        }
    }
    $xml .= '</urlset>';

    return $xml;
}
