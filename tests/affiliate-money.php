<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/affiliate.php';
foreach ([
    [affiliate_paise('100000.00'),10000000],
    [affiliate_paise('10.5'),1050],
    [affiliate_paise('0.01'),1],
    [affiliate_paise('-5'),null],
    [affiliate_paise('1e3'),null],
    [affiliate_paise('1.999'),null],
    [affiliate_commission(10000000,500),500000],
    [affiliate_commission(100,50),1],
    [affiliate_commission(100,0),0]
] as [$actual,$expected]) {
    if ($actual!==$expected) throw new RuntimeException('Affiliate money calculation failed.');
}
echo "Affiliate money tests passed.\n";
