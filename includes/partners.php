<?php
declare(strict_types=1);
require_once __DIR__.'/functions.php';

function partner_schema(): void
{
    static $ready=false;
    if ($ready) return;
    // The members table is installed last. Existing catalogue tables are unchanged.
    if (!db_one("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='partner_members'")) {
        $tables = [
            'partner_limits'=>'bucket CHAR(64) PRIMARY KEY, hits INT UNSIGNED NOT NULL, expires DATETIME NOT NULL, KEY(expires)',
            'partner_visits'=>'token CHAR(64) PRIMARY KEY, member_id BIGINT NOT NULL, expires DATETIME NOT NULL, KEY(expires)',
            'partner_leads'=>"id BIGINT AUTO_INCREMENT PRIMARY KEY, member_id BIGINT NOT NULL,
                origin VARCHAR(12) NOT NULL, enquiry_id BIGINT NOT NULL, created DATETIME DEFAULT CURRENT_TIMESTAMP,
                state VARCHAR(16) NOT NULL DEFAULT 'pending', order_ref VARCHAR(80) UNIQUE,
                currency CHAR(3), amount DECIMAL(14,2), rate DECIMAL(5,2), commission DECIMAL(14,2),
                confirmed DATETIME, requested DATETIME, paid DATETIME, transfer_ref VARCHAR(100),
                UNIQUE(origin,enquiry_id), KEY(member_id,state)",
            'partner_events'=>'id BIGINT AUTO_INCREMENT PRIMARY KEY, actor BIGINT NOT NULL, event_name VARCHAR(40) NOT NULL,
                record_id BIGINT NOT NULL, created DATETIME DEFAULT CURRENT_TIMESTAMP',
            'partner_members'=>"id BIGINT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, country VARCHAR(80) NOT NULL,
                email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
                code CHAR(16) NOT NULL UNIQUE, status VARCHAR(12) NOT NULL DEFAULT 'pending',
                rate DECIMAL(5,2) NOT NULL DEFAULT 3.00, clicks BIGINT UNSIGNED DEFAULT 0,
                created DATETIME DEFAULT CURRENT_TIMESTAMP, KEY(country)"
        ];
        foreach ($tables as $name=>$cols) db_exec("CREATE TABLE IF NOT EXISTS $name ($cols) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    $ready=true;
}

function partner_limit(string $action, int $max): bool
{
    $bucket=hash('sha256',$action.'|'.($_SERVER['REMOTE_ADDR']??'').'|'.intdiv(time(),900));
    db_exec('INSERT INTO partner_limits VALUES (?,1,UTC_TIMESTAMP()+INTERVAL 16 MINUTE)
        ON DUPLICATE KEY UPDATE hits=hits+1',[$bucket]);
    if (random_int(1,30)===1) {
        db_exec('DELETE FROM partner_limits WHERE expires<UTC_TIMESTAMP() LIMIT 500');
        db_exec('DELETE FROM partner_visits WHERE expires<UTC_TIMESTAMP() LIMIT 500');
    }
    return (int)db_one('SELECT hits FROM partner_limits WHERE bucket=?',[$bucket])['hits'] <= $max;
}

function partner_cookie(string $token): void
{
    setcookie('lab_partner',$token,[
        'expires'=>$token==='' ? 1 : time()+90*86400,'path'=>'/',
        'secure'=>str_starts_with(SITE_URL,'https://'),'httponly'=>true,'samesite'=>'Lax'
    ]);
}

function partner_visit(): ?array
{
    $token=$_COOKIE['lab_partner']??'';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D',$token)) return null;
    return db_one("SELECT m.id,m.email,m.rate FROM partner_visits v JOIN partner_members m ON m.id=v.member_id
        WHERE v.token=? AND v.expires>UTC_TIMESTAMP() AND m.status='active'",[hash('sha256',$token)]);
}

function partner_capture(string $origin,int $id,string $email): void
{
    if (empty($_COOKIE['lab_partner'])) return;
    try {
        $member=partner_visit();
        if (!$member || strcasecmp(trim($email),$member['email'])===0 ||
            (int)($_SESSION['partner_id']??0)===(int)$member['id']) return;
        db_exec('INSERT INTO partner_leads(member_id,origin,enquiry_id,rate) VALUES(?,?,?,?)',
            [$member['id'],$origin,$id,$member['rate']]);
    } catch (Throwable $e) {
        error_log("Referral attribution failed for $origin #$id");
    }
}

function partner_intro(): ?array
{
    $ref=$_GET['ref']??null;
    if (!is_string($ref) || !preg_match('/^[A-Fa-f0-9]{16}$/D',$ref) || $_SERVER['REQUEST_METHOD']!=='GET') return null;
    try {
        partner_schema();
        $m=db_one("SELECT id,code FROM partner_members WHERE code=? AND status='active'",[$ref]);
        if (!$m || (int)($_SESSION['partner_id']??0)===(int)$m['id'] || partner_visit()) return null;
        if (!partner_limit('ref',60)) return null;
        $_SESSION['partner_offer']=$m['code'];
        db_exec('UPDATE partner_members SET clicks=clicks+1 WHERE id=?',[$m['id']]);
        header('Cache-Control: private, no-store');
        return $m;
    } catch (Throwable $e) {
        error_log('Referral link temporarily unavailable');
        return null;
    }
}

function partner_money(array $row): string
{
    return $row['currency'].' '.number_format((float)$row['commission'],2);
}
