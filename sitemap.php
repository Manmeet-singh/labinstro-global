<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/catalogue-connection.php';

header('Content-Type: application/xml; charset=UTF-8');

function url_el(string $loc, string $freq = 'weekly', string $pri = '0.6', ?string $updated = null): string
{
    $mod = '';
    if ($updated && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}/',$updated)) {
        $date = substr($updated,0,10);
        [$y,$m,$d] = array_map('intval',explode('-',$date));
        if (checkdate($m,$d,$y) && $date<=gmdate('Y-m-d')) {
            $mod = "    <lastmod>{$date}</lastmod>\n";
        }
    }

    return "  <url>\n"
        . "    <loc>" . htmlspecialchars($loc, ENT_XML1) . "</loc>\n"
        . $mod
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
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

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

    foreach (sitemap_rows("updated_at", "SELECT slug, {date} FROM products WHERE is_active=1 AND robots LIKE 'index%'") as $r) {
        $xml .= url_el(
            SITE_URL . '/product/' . public_product_slug($r['slug']) . '/',
            'weekly',
            '0.8', updated: $r['updated_at']);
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
