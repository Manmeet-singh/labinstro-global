<?php
declare(strict_types=1);

// All commission values are INR paise; rates are basis points.
function affiliate_install(): void {
    db_exec("CREATE TABLE IF NOT EXISTS affiliate_partners (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
        company VARCHAR(150) NOT NULL, country VARCHAR(100) NOT NULL,
        password_hash VARCHAR(255) NOT NULL, code CHAR(24) NOT NULL UNIQUE,
        status ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
        rate_bps SMALLINT UNSIGNED NOT NULL DEFAULT 500,
        failures INT UNSIGNED NOT NULL DEFAULT 0, locked_until DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    db_exec("CREATE TABLE IF NOT EXISTS affiliate_referrals (
        rfq_id BIGINT UNSIGNED PRIMARY KEY, partner_id BIGINT UNSIGNED NOT NULL,
        rate_bps SMALLINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX(partner_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    db_exec("CREATE TABLE IF NOT EXISTS affiliate_commissions (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, rfq_id BIGINT UNSIGNED NOT NULL,
        invoice VARCHAR(190) NOT NULL UNIQUE, net_paise BIGINT UNSIGNED NOT NULL,
        commission_paise BIGINT UNSIGNED NOT NULL,
        status ENUM('approved','paid','void') NOT NULL DEFAULT 'approved',
        payment_reference VARCHAR(190) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        paid_at DATETIME NULL, INDEX(rfq_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
// Session-only attribution, first valid referral wins. No tracking for ordinary RFQs.
function affiliate_capture(): void {
    if (isset($_SESSION['affiliate_ref']) || !preg_match('/^[a-f0-9]{24}$/D',get('ref'))) return;
    try {
        $p=db_one("SELECT id FROM affiliate_partners WHERE code=? AND status='active'",[get('ref')]);
        if ($p) $_SESSION['affiliate_ref']=(int)$p['id'];
    } catch (PDOException $ex) { error_log('Affiliate capture unavailable: '.$ex->getCode()); }
}
function affiliate_attach(int $rfqId,string $buyerEmail): void {
    $id=(int)($_SESSION['affiliate_ref']??0);
    if (!$id) return;
    $p=db_one("SELECT id,email,rate_bps FROM affiliate_partners WHERE id=? AND status='active'",[$id]);
    if (!$p || strcasecmp($p['email'],$buyerEmail)===0) return;
    db_exec("INSERT INTO affiliate_referrals(rfq_id,partner_id,rate_bps) VALUES(?,?,?)",
        [$rfqId,$id,(int)$p['rate_bps']]);
}
function affiliate_paise(string $amount): ?int {
    if (!preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/D',$amount,$m)) return null;
    return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
}
function affiliate_money(int $paise): string { return 'INR '.number_format($paise/100,2); }
function affiliate_commission(int $paise,int $bps): int { return intdiv($paise*$bps+5000,10000); }
