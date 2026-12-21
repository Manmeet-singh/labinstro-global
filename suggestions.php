<?php
declare(strict_types=1);
require __DIR__.'/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
$q = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
if (mb_strlen($q)<2 || mb_strlen($q)>80) {
    echo '[]';
    exit;
}
$key = strtr($q, ['!'=>'!!','%'=>'!%','_'=>'!_']);
$like = '%'.$key.'%';
echo json_encode(public_product_rows(db_all("SELECT name, product_code, slug FROM products
    WHERE is_active=1 AND (name LIKE ? ESCAPE '!' OR product_code LIKE ? ESCAPE '!')
    ORDER BY product_code=? DESC, name LIKE ? ESCAPE '!' DESC, name LIMIT 7",
    [$like,$like,$q,$key.'%'])), JSON_INVALID_UTF8_SUBSTITUTE);
