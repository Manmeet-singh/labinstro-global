<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/seo-functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure,
    ]);
    session_name('labinstro_admin');
    session_start();
}

require_once __DIR__.'/admin-security.php';
if ($_FILES) require_once __DIR__.'/admin-uploads.php';

function admin_logged_in(): bool
{
    if (empty($_SESSION['admin_id'])) {
        return false;
    }
    security_tables();
    $account = db_one('SELECT id,password_hash FROM admins WHERE id = ? AND is_active = 1', [$_SESSION['admin_id']]);
    if (!$account || !hash_equals(login_version($account), $_SESSION['login_version'] ?? '')) {
        $_SESSION = [];
        session_regenerate_id(true);
        return false;
    }
    if (!empty($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > SESSION_TIMEOUT) {
        admin_logout();
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

function require_admin(): void
{
    if (!admin_logged_in()) {
        redirect(SITE_URL . '/admin/login.php');
    }
}

function current_admin(): ?array
{
    if (!admin_logged_in()) {
        return null;
    }
    static $admin = null;
    if ($admin === null) {
        $admin = db_one('SELECT id, name, email, username, role FROM admins WHERE id = ? AND is_active = 1', [(int)$_SESSION['admin_id']]);
    }
    return $admin ?: null;
}

function admin_login(string $username, string $password): bool
{
    return security_attempt(function() use ($username,$password) {
        $admin = db_one('SELECT * FROM admins WHERE (username=? OR email=?) AND is_active=1',[$username,$username]);
        if (!$admin || !password_verify($password,$admin['password_hash'])) return security_failure($admin);
        $id = (int)$admin['id'];
        $version = login_version($admin);
        if (factor_version($id) === '') return complete_login($admin,$version);
        session_regenerate_id(true);
        $_SESSION['pending'] = ['account'=>$id,'version'=>$version,'until'=>time()+600,'tries'=>0];
        send_factor($admin,'sign in');
        return false;
    });
}

function admin_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}
