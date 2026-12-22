<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || getenv('LABINSTRO_SKIP_INDEXNOW') === '1') exit;
$site = getenv('HOME').'/labinstroglobal.com';
if (($argv[1] ?? '') !== $site || !is_file($site.'/config/database.php')) exit(1);

require_once $site.'/includes/functions.php';
require_once $site.'/includes/indexnow.php';

if (trim((string)file_get_contents($site.'/'.INDEXNOW_KEY.'.txt')) !== INDEXNOW_KEY) exit(1);
$guideVisible = db_one("SELECT id FROM countries
    WHERE slug='uae' AND is_active=1 AND robots LIKE 'index%'
    AND NOT EXISTS (SELECT 1 FROM country_category_pages
        WHERE country_id=countries.id AND slug='dubai' AND is_active=1)");
if ($guideVisible) {
    indexnow_submit(['https://www.labinstroglobal.com/uae/dubai/']);
}
