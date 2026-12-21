<?php
declare(strict_types=1);
require_once __DIR__.'/partners.php';

function partner_setup(): void
{
    partner_schema();
    if (db_one("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='partner_identity'")) return;
    db_exec("CREATE TABLE IF NOT EXISTS partner_tokens (
        digest CHAR(64) PRIMARY KEY, member_id BIGINT NOT NULL, purpose VARCHAR(10) NOT NULL,
        expires DATETIME NOT NULL, KEY(member_id,purpose), KEY(expires)
    ) ENGINE=InnoDB");
    db_exec("CREATE TABLE IF NOT EXISTS partner_minimum (
        currency CHAR(3) PRIMARY KEY, amount DECIMAL(14,2) NOT NULL DEFAULT 0
    ) ENGINE=InnoDB");
    db_exec("INSERT IGNORE INTO partner_minimum(currency) VALUES('INR'),('USD')");
    db_exec("CREATE TABLE IF NOT EXISTS partner_identity (
        member_id BIGINT PRIMARY KEY, verified DATETIME, version INT NOT NULL DEFAULT 1,
        mail_state VARCHAR(50), mail_time DATETIME
    ) ENGINE=InnoDB");
}

function partner_mail(int $id,string $to,string $subject,string $body): bool
{
    $sent=false;
    try {
        $from=setting('email','');
        if (function_exists('mail') && filter_var($to,FILTER_VALIDATE_EMAIL) && filter_var($from,FILTER_VALIDATE_EMAIL)) {
            $sent=@mail($to,'Labinstro Global | '.$subject,$body,"From: ".$from."\r\nContent-Type: text/plain; charset=UTF-8");
        }
        db_exec('UPDATE partner_identity SET mail_state=?,mail_time=UTC_TIMESTAMP() WHERE member_id=?',
            [$subject.($sent?' · submitted':' · failed'),$id]);
    } catch (Throwable $e) {error_log('Partner mail issue for #'.$id);}
    return $sent;
}

function partner_link(int $id,string $to,string $purpose): void
{
    if (!partner_limit('mail-'.$id.'-'.$purpose,3)) return;
    db_exec('INSERT IGNORE INTO partner_identity(member_id) VALUES(?)',[$id]);
    db_exec('DELETE FROM partner_tokens WHERE expires<=UTC_TIMESTAMP() LIMIT 100');
    $token=bin2hex(random_bytes(32));
    db_exec('INSERT INTO partner_tokens VALUES(?,?,?,UTC_TIMESTAMP()+INTERVAL 30 MINUTE)',[hash('sha256',$token),$id,$purpose]);
    $label=$purpose==='verify'?'Verify email':'Reset password';
    partner_mail($id,$to,$label,"Labinstro Global referral programme\n\n".$label." within 30 minutes.\n".
        SITE_URL.'/affiliate-access.php?task='.$purpose.'#'.$token."\n\nIf you did not request this, ignore this email.");
}

function partner_current(): ?array
{
    $m=db_one('SELECT m.id,m.name,m.country,m.status,m.email,m.code,m.rate,m.clicks,i.version,i.verified
        FROM partner_members m LEFT JOIN partner_identity i ON i.member_id=m.id WHERE m.id=?',[(int)($_SESSION['partner_id']??0)]);
    if (!$m || !$m['verified'] || (int)$m['version']!==(int)($_SESSION['partner_version']??0)) {
        unset($_SESSION['partner_id'],$_SESSION['partner_version']);
        return null;
    }
    return $m;
}

function partner_request(int $member,string $currency): bool
{
    if (!in_array($currency,['INR','USD'],true)) return false;
    db()->beginTransaction();
    try {
        $minimum=db_one('SELECT amount FROM partner_minimum WHERE currency=? FOR UPDATE',[$currency]);
        $m=db_one("SELECT id FROM partner_members WHERE id=? AND status='active' FOR UPDATE",[$member]);
        if (!$m || !$minimum) {db()->rollBack();return false;}
        $items=db_all("SELECT id,commission FROM partner_leads WHERE member_id=? AND state='earned' AND currency=? FOR UPDATE",[$member,$currency]);
        $cents=0;
        foreach ($items as $it) $cents+=(int)str_replace('.','',$it['commission']);
        if (!$items || $cents<(int)str_replace('.','',$minimum['amount'])) {
            db()->rollBack();
            return false;
        }
        db_exec("UPDATE partner_leads SET state='requested',requested=UTC_TIMESTAMP() WHERE member_id=? AND state='earned' AND currency=?",[$member,$currency]);
        db()->commit();
        return true;
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
}
