<?php
declare(strict_types=1);

// Use the same published ranges as the menu, including active products for third-level pages.
function guide_range_link(array $nav, string $path, string $label): string
{
    $parts = explode('/', trim($path, '/'));
    $items = $nav;
    foreach ($parts as $depth => $slug) {
        $match = null;
        foreach ($items as $item) {
            if ($item['slug'] === $slug) {
                $match = $item;
                break;
            }
        }
        if (!$match || ($depth === 2 && empty($match['products']))) return e($label);
        $items = $match[$depth === 0 ? 'subcategories' : 'sub_subcategories'] ?? [];
    }
    return '<a href="'.e(SITE_URL.$path).'">'.e($label).'</a>';
}
