<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfg = require ROOT_PATH . '/config/database.php';
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['name'], $cfg['charset']);
    $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row ?: null;
}

function db_exec(string $sql, array $params = []): int
{
    $track = in_array(strtolower($_SERVER['HTTP_HOST'] ?? ''), ['www.labinstroglobal.com','labinstroglobal.com'], true)
        && preg_match('/^\s*(INSERT INTO|UPDATE|DELETE FROM)\s+products\b/i', $sql, $match);
    $id = 0;
    $before = null;
    if ($track) {
        require_once __DIR__.'/indexnow.php';
        if (strtoupper($match[1]) !== 'INSERT INTO') {
            $track = preg_match('/\bWHERE\s+id\s*=\s*\?\s*$/i', $sql);
            if ($track) {
                $id = (int)end($params);
                $before = indexnow_product_url($id);
            }
        }
    }
    $st = db()->prepare($sql);
    $st->execute($params);
    if ($track && $st->rowCount() > 0) {
        indexnow_queue($id ?: (int)db()->lastInsertId(), $before);
    }
    return $st->rowCount();
}

function db_insert_id(): string
{
    return db()->lastInsertId();
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function start_web_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure,
    ]);
    session_name('labinstro_web');
    session_start();
}

function csrf_token(): string
{
    start_web_session();
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token = null): bool
{
    start_web_session();
    $token = $token ?? ($_POST[CSRF_TOKEN_NAME] ?? '');
    return is_string($token) && isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
        http_response_code(403);
        exit('Invalid security token. Please refresh the page and try again.');
    }
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function current_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    return $scheme . '://' . $host . $uri;
}

function source_url(): string
{
    return substr($_POST['source_url'] ?? ($_SERVER['HTTP_REFERER'] ?? current_url()), 0, 500);
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db_all('SELECT setting_key, setting_value FROM settings') as $row) {
                $cache[$row['setting_key']] = (string)$row['setting_value'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return $cache[$key] ?? $default;
}

function save_setting(string $key, string $value): void
{
    db_exec(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        [$key, $value]
    );
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text) ?? '';
    return trim($text, '-') ?: 'item';
}

// Keep stored slugs intact. Only publish an alias when exactly one active
// product owns the pair and its category still exists.
function product_aliases(): array
{
    static $aliases = null;
    if ($aliases !== null) return $aliases;
    $map = require __DIR__.'/product-aliases.php';
    $keys = array_merge(array_keys($map),array_values($map));
    $slots = implode(',',array_fill(0,count($keys),'?'));
    $owners = [];
    foreach (db_all("SELECT p.id,p.slug,p.is_active,c.id AS category_exists
        FROM products p LEFT JOIN categories c ON c.id=p.category_id
        WHERE p.slug IN ($slots)", $keys) as $row) {
        $owners[strtolower($row['slug'])][] = $row;
    }
    $aliases = ['public'=>[], 'stored'=>[], 'owner'=>[]];
    foreach ($map as $old=>$short) {
        $matches = array_merge($owners[$old] ?? [],$owners[$short] ?? []);
        if (count($matches)!==1) continue;
        $row = $matches[0];
        $aliases['owner'][$short] = (int)$row['id'];
        if (!$row['is_active'] || !$row['category_exists']) continue;
        $aliases['public'][$old] = $short;
        $aliases['stored'][$short] = $row['slug'];
    }
    return $aliases;
}

function public_product_slug(string $slug): string
{
    if (!str_contains($slug,'-key-features-one-per-line')) return $slug;
    return product_aliases()['public'][$slug] ?? $slug;
}

function public_product_rows(array $rows): array
{
    foreach ($rows as &$row) $row['slug'] = public_product_slug($row['slug']);
    return $rows;
}

function unique_slug(string $table, string $slug, ?int $ignoreId = null, string $col = 'slug'): string
{
    $base = slugify($slug);
    $productSlug = $table === 'products' && $col === 'slug';
    if ($productSlug) {
        $base = preg_replace('/(?:^|-)key-features-one-per-line(?:-.*)?$/', '', $base) ?: 'item';
    }
    $try = $base;
    $i = 2;
    while (true) {
        $sql = "SELECT id FROM {$table} WHERE {$col} = ?";
        $params = [$try];
        if ($ignoreId) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreId;
        }
        $owner = $productSlug ? (product_aliases()['owner'][$try] ?? null) : null;
        if ((!$owner || $owner === $ignoreId) && !db_one($sql, $params)) {
            return $try;
        }
        $try = $base . '-' . $i++;
    }
}

function media_url(?string $path): string
{
    if (!$path) {
        return SITE_URL . '/assets/images/placeholder-product.svg';
    }
    if (str_starts_with($path, 'http')) {
        return $path;
    }
    return SITE_URL . '/' . ltrim($path, '/');
}

function whatsapp_link(string $text = ''): string
{
    $num = preg_replace('/\D+/', '', setting('whatsapp', ''));
    $q = $text !== '' ? '?text=' . rawurlencode($text) : '';
    return 'https://wa.me/' . $num . $q;
}

function mail_inquiry_link(string $subject, string $body = ''): string
{
    return 'mailto:' . setting('email', 'export@labinstroglobal.com') . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body);
}

function categories_nav(): array
{
    static $nav = null;

    if ($nav !== null) {
        return $nav;
    }

    $cats = db_all(
        'SELECT *
         FROM categories
         WHERE is_active = 1
         ORDER BY sort_order, name'
    );

    $subs = db_all(
        'SELECT *
         FROM subcategories
         WHERE is_active = 1
         ORDER BY sort_order, name'
    );

    $subSubs = db_all(
        'SELECT *
         FROM sub_subcategories
         WHERE is_active = 1
         ORDER BY sort_order, name'
    );

    $products = db_all(
        'SELECT id, name, slug, product_code, category_id, subcategory_id, sub_subcategory_id
         FROM products
         WHERE is_active = 1
         ORDER BY sort_order, name'
    );

    $subSubsBySub = [];
    foreach ($subSubs as $ss) {
        $subcategoryId = (int)$ss['subcategory_id'];
        $subSubsBySub[$subcategoryId][] = $ss;
    }

    $productsBySub = [];
    $productsBySubSub = [];

    foreach ($products as $p) {
        $subcategoryId = (int)($p['subcategory_id'] ?? 0);
        $subSubcategoryId = (int)($p['sub_subcategory_id'] ?? 0);

        if ($subcategoryId > 0) {
            $productsBySub[$subcategoryId][] = $p;
        }

        if ($subSubcategoryId > 0) {
            $productsBySubSub[$subSubcategoryId][] = $p;
        }
    }

    $byCat = [];

    foreach ($subs as $s) {
        $subcategoryId = (int)$s['id'];
        $categoryId = (int)$s['category_id'];

        $s['products'] = $productsBySub[$subcategoryId] ?? [];
        $s['sub_subcategories'] = $subSubsBySub[$subcategoryId] ?? [];

        foreach ($s['sub_subcategories'] as &$ss) {
            $ssId = (int)$ss['id'];
            $ss['products'] = $productsBySubSub[$ssId] ?? [];
        }
        unset($ss);

        $byCat[$categoryId][] = $s;
    }

    foreach ($cats as &$c) {
        $categoryId = (int)$c['id'];
        $c['subcategories'] = $byCat[$categoryId] ?? [];
    }
    unset($c);

    $nav = $cats;
    return $nav;
}

function rfq_basket(): array
{
    start_web_session();
    return $_SESSION[RFQ_SESSION_KEY] ?? [];
}

function rfq_count(): int
{
    $n = 0;
    foreach (rfq_basket() as $item) {
        $n += (int)($item['qty'] ?? 1);
    }
    return $n;
}

function rfq_add(int $productId, int $qty = 1): void
{
    start_web_session();
    $p = db_one('SELECT id, name, product_code, slug, main_image FROM products WHERE id = ? AND is_active = 1', [$productId]);
    if (!$p) {
        return;
    }
    $basket = $_SESSION[RFQ_SESSION_KEY] ?? [];
    if (isset($basket[$productId])) {
        $basket[$productId]['qty'] += $qty;
    } else {
        $basket[$productId] = [
            'id' => (int)$p['id'],
            'name' => $p['name'],
            'product_code' => $p['product_code'],
            'slug' => public_product_slug($p['slug']),
            'image' => $p['main_image'],
            'qty' => max(1, $qty),
        ];
    }
    $_SESSION[RFQ_SESSION_KEY] = $basket;
}

function rfq_update(int $productId, int $qty): void
{
    start_web_session();
    if (empty($_SESSION[RFQ_SESSION_KEY][$productId])) {
        return;
    }
    if ($qty < 1) {
        unset($_SESSION[RFQ_SESSION_KEY][$productId]);
        return;
    }
    $_SESSION[RFQ_SESSION_KEY][$productId]['qty'] = $qty;
}

function rfq_remove(int $productId): void
{
    start_web_session();
    unset($_SESSION[RFQ_SESSION_KEY][$productId]);
}

function rfq_clear(): void
{
    start_web_session();
    $_SESSION[RFQ_SESSION_KEY] = [];
}

function next_rfq_number(): string
{
    $year = date('Y');
    $row = db_one("SELECT rfq_number FROM rfq_requests WHERE rfq_number LIKE ? ORDER BY id DESC LIMIT 1", ['RFQ-' . $year . '-%']);
    $n = 1;
    if ($row && preg_match('/RFQ-\d{4}-(\d+)/', $row['rfq_number'], $m)) {
        $n = (int)$m[1] + 1;
    }
    return sprintf('RFQ-%s-%04d', $year, $n);
}

function send_admin_mail(string $subject, string $body): bool
{
    $to = setting('email', '');
    if ($to === '') {
        return false;
    }
    $headers = 'From: ' . $to . "\r\nContent-Type: text/plain; charset=UTF-8";
    return @mail($to, $subject, $body, $headers);
}

function allowed_image_mime(): array
{
    return ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
}

function upload_image(array $file, string $subdir): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }
    if (($file['size'] ?? 0) > MAX_IMAGE_BYTES) {
        throw new RuntimeException('Image exceeds 4 MB limit.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $map = allowed_image_mime();
    if (!isset($map[$mime])) {
        throw new RuntimeException('Only JPG, PNG and WEBP images are allowed.');
    }
    $ext = $map[$mime];
    $dir = UPLOAD_PATH . '/' . trim($subdir, '/');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Could not store uploaded image.');
    }
    return 'uploads/' . trim($subdir, '/') . '/' . $name;
}

function upload_pdf(array $file, string $subdir = 'catalogues'): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('PDF upload failed.');
    }
    if (($file['size'] ?? 0) > MAX_PDF_BYTES) {
        throw new RuntimeException('PDF exceeds 20 MB limit.');
    }
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        throw new RuntimeException('Only PDF files are allowed.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
        throw new RuntimeException('Invalid PDF file.');
    }
    $dir = UPLOAD_PATH . '/' . $subdir;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Could not store PDF.');
    }
    return 'uploads/' . $subdir . '/' . $name;
}

function paginate(int $total, int $page, int $per = 12): array
{
    $pages = max(1, (int)ceil($total / $per));
    $page = max(1, min($page, $pages));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per, 'per' => $per, 'total' => $total];
}

function pagination_html(array $p, string $base, ?string $firstUrl = null): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pagination-nav" aria-label="Pagination"><ul class="pagination">';
    $sep = str_contains($base, '?') ? '&' : '?';
    for ($i = 1; $i <= $p['pages']; $i++) {
        $url = $i === 1 ? ($firstUrl ?? $base) : $base . $sep . 'page=' . $i;
        $cls = $i === $p['page'] ? 'active' : '';
        $rel = $i === $p['page'] + 1 ? ' rel="next"' : ($i === $p['page'] - 1 ? ' rel="prev"' : '');
        $html .= '<li class="' . $cls . '"><a href="' . e($url) . '"' . $rel . '>' . $i . '</a></li>';
    }
    $html .= '</ul></nav>';
    return $html;
}

function excerpt(?string $html, int $len = 160): string
{
    $t = trim(preg_replace('/\s+/', ' ', strip_tags((string)$html)) ?? '');
    if (mb_strlen($t) <= $len) {
        return $t;
    }
    return mb_substr($t, 0, $len - 1) . '…';
}

function nl2li(?string $text): string
{
    $text = trim((string)$text);
    if ($text === '') {
        return '';
    }
    if (str_contains($text, '<li') || str_contains($text, '<p')) {
        return $text;
    }
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    $html = '<ul>';
    foreach ($lines as $line) {
        $line = trim($line, " \t-•");
        if ($line !== '') {
            $html .= '<li>' . e($line) . '</li>';
        }
    }
    return $html . '</ul>';
}

function flash_set(string $type, string $msg): void
{
    start_web_session();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): ?array
{
    start_web_session();
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function post(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $default));
}

function get(string $key, string $default = ''): string
{
    return trim((string)($_GET[$key] ?? $default));
}

function breadcrumbs_html(array $crumbs): string
{
    $html = '<nav class="breadcrumbs" aria-label="Breadcrumb"><ol>';
    $last = count($crumbs) - 1;
    foreach ($crumbs as $i => $c) {
        if ($i === $last || empty($c['url'])) {
            $html .= '<li aria-current="page">' . e($c['name']) . '</li>';
        } else {
            $html .= '<li><a href="' . e($c['url']) . '">' . e($c['name']) . '</a></li>';
        }
    }
    return $html . '</ol></nav>';
}

function related_products(array $product, int $limit = 4): array
{
    return db_all(
        'SELECT * FROM products WHERE is_active = 1 AND category_id = ? AND id <> ? ORDER BY is_featured DESC, id DESC LIMIT ' . (int)$limit,
        [(int)$product['category_id'], (int)$product['id']]
    );
}

function featured_products(int $limit = 8): array
{
    return db_all('SELECT * FROM products WHERE is_active = 1 AND is_featured = 1 ORDER BY sort_order, id DESC LIMIT ' . (int)$limit);
}

function latest_products(int $limit = 8): array
{
    return db_all('SELECT * FROM products WHERE is_active = 1 AND is_latest = 1 ORDER BY updated_at DESC LIMIT ' . (int)$limit);
}

function product_photo_available(?string $path): bool
{
    if (!$path) return false;
    if (preg_match('~^https?://~i',$path)) return true;
    return !str_contains($path,'..') && is_file(ROOT_PATH.'/'.ltrim($path,'/'));
}

// Cache one bounded listing thumbnail per large local product photo. The
// original remains available for detail zoom. Hosts without GD keep originals.
function listing_photo(?string $path): string
{
    if (!product_photo_available($path)) return media_url(null);
    $original = media_url($path);
    if (!$path || !preg_match('~^uploads/products/[^/]+\.(?:jpe?g|png|webp)$~iD',$path)) return $original;
    $src = ROOT_PATH.'/'.$path;
    if (!is_file($src) || !is_readable($src) || filesize($src)<150000 || filesize($src)>4194304) return $original;
    $key = hash('sha256',$path.'|'.filemtime($src).'|'.filesize($src));
    $relative = 'uploads/products/cards/'.$key.'.webp';
    $dest = ROOT_PATH.'/'.$relative;
    if (is_file($dest)) return media_url($relative);
    static $generated = 0;
    if ($generated>=2 || !function_exists('imagewebp') || !function_exists('imagecreatefromstring')) return $original;
    $info = @getimagesize($src);
    if (!$info || !$info[0] || !$info[1] || $info[0]*$info[1]>4000000) return $original;
    if ($info[2]===IMAGETYPE_JPEG && (!function_exists('exif_read_data') || (@exif_read_data($src)['Orientation'] ?? 1)!=1)) return $original;
    $generated++;
    $dir = dirname($dest);
    if ((!is_dir($dir) && !@mkdir($dir,0755,true)) || !is_writable($dir)) return $original;
    $tmp = $dest.'.'.bin2hex(random_bytes(6)).'.tmp';
    try {
        $img = @imagecreatefromstring(file_get_contents($src));
        if (!$img) return $original;
        $ratio = min(1,640/max($info[0],$info[1]));
        $w=max(1,(int)round($info[0]*$ratio));
        $h=max(1,(int)round($info[1]*$ratio));
        $card=imagecreatetruecolor($w,$h);
        imagealphablending($card,false);
        imagesavealpha($card,true);
        imagecopyresampled($card,$img,0,0,0,0,$w,$h,$info[0],$info[1]);
        if (@imagewebp($card,$tmp,82) && is_file($tmp) && filesize($tmp)>0 && filesize($tmp)<filesize($src)
            && @getimagesize($tmp) && @chmod($tmp,0644) && @rename($tmp,$dest)) return media_url($relative);
    } catch (Throwable $e) {
        error_log('Listing thumbnail skipped');
    } finally {
        if (is_file($tmp)) @unlink($tmp);
    }
    return $original;
}

function product_card(array $p): string
{
    $img = listing_photo($p['main_image'] ?? '');
    $alt = e(trim((string)$p['image_alt']) ?: $p['name']);
    $url = SITE_URL . '/product/' . e(public_product_slug($p['slug'])) . '/';
    return '<article class="product-card">'
        . '<a class="product-card__img" href="' . $url . '"><img src="' . e($img) . '" alt="' . $alt . '" loading="lazy" decoding="async" width="480" height="360"></a>'
        . '<div class="product-card__body">'
        . '<p class="product-card__code">' . e($p['product_code']) . '</p>'
        . '<h3><a href="' . $url . '">' . e($p['name']) . '</a></h3>'
        . '<p class="product-card__excerpt">' . e(excerpt($p['short_description'] ?? '', 110)) . '</p>'
        . '<div class="product-card__actions">'
        . '<a class="btn btn-outline" href="' . $url . '">View Details</a>'
        . '<form method="post" action="' . SITE_URL . '/rfq.php" class="inline-form">'
        . csrf_field()
        . '<input type="hidden" name="action" value="add">'
        . '<input type="hidden" name="product_id" value="' . (int)$p['id'] . '">'
        . '<button class="btn btn-primary" type="submit">Add to RFQ</button>'
        . '</form></div></div></article>';
}

function country_list_public(): array
{
    return db_all('SELECT * FROM countries WHERE is_active = 1 ORDER BY name');
}

function region_list_public(): array
{
    return db_all('SELECT * FROM regions WHERE is_active = 1 ORDER BY sort_order, name');
}

require_once __DIR__.'/visitors.php';
// Check root public scripts before processing form submissions. Admin remains reachable.
if (dirname($_SERVER['SCRIPT_FILENAME'] ?? '') === ROOT_PATH) va_context();

function init_request(): void
{
    start_web_session();
    va_context();
    apply_redirects();
}

function render_404(): never
{
    http_response_code(404);
    $pageTitle = 'Page not found';
    $meta = seo_meta(['title' => 'Page not found | LABINSTRO GLOBAL', 'robots' => 'noindex,follow', 'description' => 'The requested page could not be found.']);
    $crumbs = [['name' => 'Home', 'url' => SITE_URL . '/'], ['name' => '404']];
    require ROOT_PATH . '/includes/header.php';
    echo '<section class="page-hero"><div class="container"><h1>Page not found</h1><p>The page you requested is unavailable. Explore our product catalogue or send an RFQ.</p><a class="btn btn-primary" href="' . SITE_URL . '/products.php">Browse Products</a></div></section>';
    require ROOT_PATH . '/includes/footer.php';
    exit;
}
