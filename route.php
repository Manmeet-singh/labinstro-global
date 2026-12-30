<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';

$route = trim((string)($_GET['_route'] ?? ''), '/');
$parts = $route === '' ? [] : explode('/', $route);

if ($route === 'contact') {
    require __DIR__.'/contact.php';
    exit;
}

if (count($parts) === 1) {
    $slug = $parts[0];
    $region = db_one('SELECT * FROM regions WHERE slug = ? AND is_active = 1', [$slug]);
    if ($region) {
        require __DIR__ . '/includes/views/region-page.php';
        exit;
    }
    $country = db_one('SELECT * FROM countries WHERE slug = ? AND is_active = 1', [$slug]);
    if ($country) {
        require __DIR__ . '/includes/views/country-page.php';
        exit;
    }
    $category = db_one('SELECT * FROM categories WHERE slug = ? AND is_active = 1', [$slug]);
    if ($category) {
        $subcategory = null;
        require __DIR__ . '/includes/views/category-page.php';
        exit;
    }
    $page = db_one('SELECT * FROM pages WHERE slug = ? AND is_active = 1', [$slug]);
    if ($page) {
        require __DIR__ . '/includes/views/cms-page.php';
        exit;
    }
}

if (count($parts) === 2 || count($parts) === 3) {
    $country = count($parts) === 2 ? db_one('SELECT * FROM countries WHERE slug = ? AND is_active = 1', [$parts[0]]) : null;
    if ($country) {
        $cc = db_one(
            'SELECT ccp.*, c.name AS category_name, c.slug AS category_slug FROM country_category_pages ccp JOIN categories c ON c.id = ccp.category_id WHERE ccp.country_id = ? AND ccp.slug = ? AND ccp.is_active = 1',
            [(int)$country['id'], $parts[1]]
        );
        if ($cc) {
            require __DIR__ . '/includes/views/country-category-page.php';
            exit;
        }
        // Existing country categories take precedence over destination guides.
        if ($parts[0] === 'uae') {
            $cityGuides = require __DIR__ . '/includes/uae-cities.php';
            if (isset($cityGuides[$parts[1]])) {
                $guide = $cityGuides[$parts[1]];
                require __DIR__ . '/includes/views/uae-city.php';
                exit;
            }
        }
    }
    $category = db_one('SELECT * FROM categories WHERE slug = ? AND is_active = 1', [$parts[0]]);
    if ($category) {
        $subcategory = db_one('SELECT * FROM subcategories WHERE category_id = ? AND slug = ? AND is_active = 1', [(int)$category['id'], $parts[1]]);
        if ($subcategory) {
            $subSubcategory = null;
            if (count($parts) === 3) {
                $subSubcategory = db_one(
                    'SELECT * FROM sub_subcategories WHERE category_id = ? AND subcategory_id = ? AND slug = ? AND is_active = 1',
                    [(int)$category['id'], (int)$subcategory['id'], $parts[2]]
                );
                if (!$subSubcategory) {
                    render_404();
                }
            }
            require __DIR__ . '/includes/views/category-page.php';
            exit;
        }
    }
}

require_once __DIR__ . "/includes/legacy-catalogue.php";
redirect_legacy_catalogue($route);
render_404();
