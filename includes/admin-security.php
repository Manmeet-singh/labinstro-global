<?php
declare(strict_types=1);

function security_tables(): void
{
    static $ready = false;
    if ($ready) return;
    db()->exec("CREATE TABLE IF NOT EXISTS admin_events (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        account_id INT UNSIGNED NULL, addr VARCHAR(45) NOT NULL,
        event_name VARCHAR(32) NOT NULL, happened DATETIME NOT NULL,
        INDEX(addr,happened), INDEX(account_id,happened), INDEX(happened)
    ) ENGINE=InnoDB");
    db()->exec("CREATE TABLE IF NOT EXISTS admin_email_factor (account_id INT UNSIGNED PRIMARY KEY, version CHAR(32) NOT NULL, backups TEXT NOT NULL) ENGINE=InnoDB");
    $ready = true;
}

function security_event(?int $id, string $event): void
{
    db_exec('INSERT INTO admin_events(account_id,addr,event_name,happened) VALUES(?,?,?,UTC_TIMESTAMP())',
        [$id,client_ip(),$event]);
    db_exec('DELETE FROM admin_events WHERE happened < UTC_TIMESTAMP() - INTERVAL 30 DAY LIMIT 100');
}

function security_mail(string $email, string $subject, string $body): bool
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !function_exists('mail')) return false;
    return @mail($email, 'Labinstro Global - '.$subject, $body,
        "From: Labinstro Global <no-reply@labinstroglobal.com>\r\nContent-Type: text/plain; charset=UTF-8");
}

function security_alert(array $admin, string $reason): void
{
    $id = (int)$admin['id'];
    if (db_one("SELECT 1 FROM admin_events WHERE account_id=? AND event_name IN ('Alert submitted','Alert failed')
        AND happened > UTC_TIMESTAMP() - INTERVAL 15 MINUTE",[$id])) return;
    $body = $reason."\nTime (UTC): ".gmdate('Y-m-d H:i:s')."\nIP: ".client_ip().
        "\nIf this was not you, open your usual admin login directly and review your login history. Never share passwords or codes.";
    $ok = security_mail($admin['email'],'Admin security alert',$body);
    security_event($id, $ok ? 'Alert submitted' : 'Alert failed');
}

// Serialize authentication checks for one remote IP, including parallel requests.
function security_attempt(callable $attempt): bool
{
    security_tables();
    $lock = 'labinstro:'.client_ip();
    if (!(int)db_one('SELECT GET_LOCK(?, 3) AS acquired',[$lock])['acquired']) return false;
    try {
        $block = db_one("SELECT 1 FROM admin_events WHERE addr=? AND event_name='15 minute block'
            AND happened > UTC_TIMESTAMP() - INTERVAL 15 MINUTE", [client_ip()]);
        if ($block) {
            http_response_code(429);
            return false;
        }
        return $attempt();
    } finally {
        db_one('SELECT RELEASE_LOCK(?)',[$lock]);
    }
}

function security_failure(?array $admin): bool
{
    $id = $admin ? (int)$admin['id'] : null;
    security_event($id,'Failed login');
    $count = db_one("SELECT COUNT(*) AS n FROM admin_events WHERE addr=? AND event_name='Failed login'
        AND happened > UTC_TIMESTAMP() - INTERVAL 15 MINUTE AND id >
        (SELECT COALESCE(MAX(id),0) FROM admin_events WHERE addr=? AND event_name='Signed in')",
        [client_ip(),client_ip()]);
    if ((int)$count['n'] >= 5) {
        security_event($id,'15 minute block');
        http_response_code(429);
        if ($admin) security_alert($admin,'Five failed sign-in attempts from one IP. That IP is temporarily blocked.');
    }
    return false;
}

function factor_version(int $id): string
{
    return db_one('SELECT version FROM admin_email_factor WHERE account_id=?',[$id])['version'] ?? '';
}

function login_version(array $admin): string
{
    return hash('sha256',$admin['password_hash'].factor_version((int)$admin['id']));
}

function send_factor(array $admin, string $purpose): bool
{
    $id = (int)$admin['id'];
    if (db_one("SELECT 1 FROM admin_events WHERE account_id=? AND event_name='Code submitted'
        AND happened > UTC_TIMESTAMP() - INTERVAL 60 SECOND",[$id])) return false;
    $code = (string)random_int(10000000,99999999);
    $challenge = ['account'=>$id,'purpose'=>$purpose,'version'=>login_version($admin),
        'until'=>time()+600,'tries'=>0,'hash'=>password_hash($code,PASSWORD_DEFAULT)];
    unset($_SESSION['challenge']);
    if (!security_mail($admin['email'],'Your verification code',
        "Your code to $purpose is $code. It expires in 10 minutes. Never share this code. If this was not you, change your password.")) {
        security_event($id,'Code email failed');
        return false;
    }
    security_event($id,'Code submitted');
    $_SESSION['challenge'] = $challenge;
    return true;
}

function check_factor(array $admin, string $purpose, string $code): bool
{
    $challenge = $_SESSION['challenge'] ?? null;
    if (!$challenge || $challenge['purpose'] !== $purpose || $challenge['account'] !== (int)$admin['id']
        || $challenge['until'] < time() || $challenge['tries'] >= 5
        || !hash_equals($challenge['version'],login_version($admin))) return false;
    $_SESSION['challenge']['tries']++;
    if (!preg_match('/^[0-9]{8}$/D',$code) || !password_verify($code,$challenge['hash'])) return false;
    unset($_SESSION['challenge']);
    return true;
}

function consume_backup(int $id, string $code): bool
{
    if (!preg_match('/^[a-f0-9]{24}$/D',$code)) return false;
    $row = db_one('SELECT backups FROM admin_email_factor WHERE account_id=?',[$id]);
    if (!$row) return false;
    $list = json_decode($row['backups'],true);
    $index = array_search(hash('sha256',$code),$list,true);
    if ($index === false) return false;
    unset($list[$index]);
    return db_exec('UPDATE admin_email_factor SET backups=? WHERE account_id=? AND backups=?',
        [json_encode(array_values($list)),$id,$row['backups']]) === 1;
}

function complete_login(array $admin,string $version): bool
{
    $id = (int)$admin['id'];
    $known = db_one("SELECT 1 FROM admin_events WHERE account_id=? AND addr=? AND event_name='Signed in' LIMIT 1",[$id,client_ip()]);
    security_event($id,'Signed in');
    if (!$known) security_alert($admin,'Admin sign-in from a new IP address.');
    db_exec('UPDATE admins SET last_login_at=NOW(),last_login_ip=? WHERE id=?',[client_ip(),$id]);
    session_regenerate_id(true);
    $_SESSION = ['admin_id'=>$id,'login_version'=>$version,'last_activity'=>time()];
    return true;
}

function verify_signin(string $code): bool
{
    return security_attempt(function() use ($code) {
        $pending = $_SESSION['pending'] ?? null;
        if (!$pending || $pending['until'] < time()) {
            unset($_SESSION['pending']);
            return false;
        }
        $admin = db_one('SELECT * FROM admins WHERE id=? AND is_active=1',[$pending['account']]);
        if (!$admin || !hash_equals($pending['version'],login_version($admin))) {
            unset($_SESSION['pending']);
            return false;
        }
        if (!check_factor($admin,'sign in',$code) && !consume_backup((int)$admin['id'],$code)) {
            if (++$_SESSION['pending']['tries'] >= 5) unset($_SESSION['pending']);
            return security_failure($admin);
        }
        return complete_login($admin,$pending['version']);
    });
}
