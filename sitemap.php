<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';

header('Content-Type: application/xml; charset=UTF-8');

function url_el(string $loc, string $freq = 'weekly', string $pri = '0.6'): string
{
    $mod = sitemap_lastmod();

    return "  <url>\n"
        . "    <loc>" . htmlspecialchars($loc, ENT_XML1) . "</loc>\n"
        . "    <lastmod>{$mod}</lastmod>\n"
        . "    <changefreq>{$freq}</changefreq>\n"
        . "    <priority>{$pri}</priority>\n"
        . "  </url>\n";
}

$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$xml .= url_el(SITE_URL . '/', 'daily', '1.0');
$xml .= url_el(SITE_URL . "/shipping.php");
$xml .= url_el(SITE_URL . "/shipping-hi.php");

foreach (db_all("SELECT slug FROM pages WHERE is_active=1 AND robots LIKE 'index%'") as $r) {
    $xml .= url_el(SITE_URL . '/' . $r['slug'] . '/');
}

foreach (db_all("SELECT slug FROM categories WHERE is_active=1 AND robots LIKE 'index%'") as $r) {
    $xml .= url_el(SITE_URL . '/' . $r['slug'] . '/', 'weekly', '0.8');
}

foreach (db_all("SELECT s.slug, c.slug cs
                 FROM subcategories s
                 JOIN categories c ON c.id=s.category_id
                 WHERE s.is_active=1
                 AND c.is_active=1
                 AND s.robots LIKE 'index%'") as $r) {

    $xml .= url_el(
        SITE_URL . '/' . $r['cs'] . '/' . $r['slug'] . '/'
    );
}

foreach (db_all("SELECT t.slug, s.slug AS parent, c.slug AS category
    FROM sub_subcategories t JOIN subcategories s ON s.id=t.subcategory_id AND s.category_id=t.category_id
    JOIN categories c ON c.id=t.category_id
    WHERE c.is_active=1 AND s.is_active=1 AND t.is_active=1 AND t.slug<>'' AND EXISTS (SELECT 1 FROM products p WHERE p.category_id=c.id AND p.subcategory_id=s.id AND p.sub_subcategory_id=t.id AND p.is_active=1)") as $r) {
    $xml .= url_el(SITE_URL.'/'.$r['category'].'/'.$r['parent'].'/'.$r['slug'].'/');
}

foreach (db_all("SELECT slug FROM products WHERE is_active=1 AND robots LIKE 'index%'") as $r) {
    $xml .= url_el(
        SITE_URL . '/product/' . public_product_slug($r['slug']) . '/',
        'weekly',
        '0.8'
    );
}

foreach (db_all("SELECT slug FROM blogs WHERE is_published=1 AND robots LIKE 'index%'") as $r) {
    $xml .= url_el(
        SITE_URL . '/knowledge/' . $r['slug'] . '/',
        'weekly',
        '0.6'
    );
}

foreach (db_all("SELECT slug FROM countries WHERE is_active=1 AND robots LIKE 'index%'") as $r) {
    $xml .= url_el(
        SITE_URL . '/' . $r['slug'] . '/',
        'weekly',
        '0.7'
    );
}

foreach (db_all("SELECT slug FROM regions WHERE is_active=1 AND robots LIKE 'index%'") as $r) {
    $xml .= url_el(
        SITE_URL . '/' . $r['slug'] . '/',
        'monthly',
        '0.6'
    );
}

foreach (db_all("SELECT cc.slug, co.slug cs
                 FROM country_category_pages cc
                 JOIN countries co ON co.id=cc.country_id
                 WHERE cc.is_active=1 AND co.is_active=1
                 AND cc.robots LIKE 'index%'") as $r) {

    $xml .= url_el(
        SITE_URL . '/' . $r['cs'] . '/' . $r['slug'] . '/',
        'weekly',
        '0.6'
    );
}

$xml .= '</urlset>';

echo $xml;