<?php
declare(strict_types=1);
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/includes/seo-functions.php';
$first = db_one('SELECT * FROM products WHERE id=? AND is_active=1',[(int)get('id')]);
if (!$first) render_404();
$products = [$first];
$other = (int)get('compare');
if ($other && $other !== (int)$first['id']) {
    $second = db_one('SELECT * FROM products WHERE id=? AND category_id=? AND is_active=1',[$other,$first['category_id']]);
    if (!$second) render_404();
    $products[] = $second;
}
$options = db_all('SELECT id,name,product_code FROM products WHERE category_id=? AND id<>? AND is_active=1 ORDER BY name',[$first['category_id'],$first['id']]);
$fields = ['product_code'=>'Product code','model'=>'Model','short_description'=>'Overview','specifications'=>'Specifications',
    'features'=>'Features','applications'=>'Applications','available_models'=>'Available models','accessories'=>'Accessories',
    'packaging_details'=>'Packaging','country_of_origin'=>'Origin'];
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,follow">
<title><?= e($first['name']) ?> | Labinstro Global</title>
<style>
body{max-width:1020px;margin:auto;padding:20px;color:#092e4d;font:16px/1.5 system-ui}
header,form{display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap}
header{padding-bottom:14px;border-bottom:4px solid #d86019;letter-spacing:2px}
form{margin:22px 0;background:#edf4fa;padding:14px}select,button{padding:11px;font:inherit;border:1px solid #aec4d6;border-radius:5px;max-width:100%}
button{color:white;background:#084c85;cursor:pointer}select{flex:1;min-width:0}a{color:#084c85}
table{border-collapse:collapse;width:100%;table-layout:fixed}td,th{padding:12px;border:1px solid #d3e1ed;vertical-align:top;text-align:left;overflow-wrap:anywhere}
th:first-child{width:20%}img{display:block;width:100%;height:175px;object-fit:contain}td{white-space:pre-line}
@media(max-width:620px){body{padding:10px;font-size:14px}td,th{padding:5px}img{height:105px}select{flex-basis:100%}}
@media print{nav,form,button{display:none}body{font-size:10pt}tr{break-inside:avoid}a{text-decoration:none;color:inherit}}
</style>
<header><b>LABINSTRO GLOBAL</b><button onclick="window.print()">Print / Save as PDF</button></header>
<h1><?= count($products)>1?'Product comparison':'Product data sheet' ?></h1>
<nav><a href="./product/<?= e(public_product_slug($first['slug'])) ?>/">← Back to product</a> · In the print dialog, choose Save as PDF.</nav>
<?php if ($options): ?><form>
<input type="hidden" name="id" value="<?= (int)$first['id'] ?>">
<select name="compare" aria-label="Compare with"><option value="">Single product</option>
<?php foreach ($options as $opt): ?><option value="<?= (int)$opt['id'] ?>" <?= $other===(int)$opt['id']?'selected':'' ?>><?= e($opt['name'].' · '.$opt['product_code']) ?></option><?php endforeach; ?>
</select><button>Update comparison</button></form><?php endif; ?>
<table><thead><tr><th>Product</th><?php foreach ($products as $p): ?>
<th><a href="./product/<?= e(public_product_slug($p['slug'])) ?>/"><?= e($p['name']) ?></a>
<?php if (product_photo_available($p['main_image'])): ?><img src="<?= e(media_url($p['main_image'])) ?>" alt="<?= e($p['name']) ?>"><?php endif; ?></th>
<?php endforeach; ?></tr></thead><tbody>
<?php foreach ($fields as $k=>$label):
    $values = array_map(static function($p) use ($k) {
        $text = preg_replace('~<br\s*/?>|</(?:p|tr|li)>~i',"\n",(string)($p[$k]??''));
        return trim(html_entity_decode(strip_tags(str_ireplace('</td>','  ',$text)),ENT_QUOTES|ENT_HTML5,'UTF-8'));
    },$products);
    if (!array_filter($values)) continue; ?>
<tr><th><?= e($label) ?></th><?php foreach ($values as $v): ?><td><?= e($v ?: '—') ?></td><?php endforeach; ?></tr>
<?php endforeach; ?></tbody></table>
<p><?= e(setting('email','')) ?> · <?= e(SITE_URL) ?></p></html>
