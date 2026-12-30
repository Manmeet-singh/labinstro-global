<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';
$page = db_one("SELECT * FROM pages WHERE slug='about'");
$meta = seo_meta([
    'title' => 'Equipment Supply and Ordering Guide | LABINSTRO GLOBAL',
    'description' => 'See what Labinstro Global supplies and how to prepare a product list for an institutional quotation.',
    'canonical' => SITE_URL . '/about.php',
]);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'About Us']];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1>About LABINSTRO GLOBAL</h1>
    <p>Scientific Solutions for a Better World — an international supplier and exporter of scientific instruments, laboratory equipment, hospital and medical equipment, glassware, plasticware, educational laboratory equipment and research instruments.</p>
  </div>
</section>
<section class="section">
  <div class="container prose">
    <?= $page['content'] ?? '' ?>
    <h2>What we supply</h2>
    <p>The catalogue covers hospital beds and ward furniture, autoclaves and suction units, borosilicate glassware, physics and chemistry teaching apparatus, biology models and microscopes, plastic labware, ovens, incubators, centrifuges, meters, balances, school science kits, laboratory benches and fume hoods, and research/testing systems.</p>
    <h2>How buyers work with us</h2>
    <p>Shortlist products, add them to an RFQ with quantities, and include destination and specification notes. The export desk replies with a quotation — there is no online payment or retail cart.</p>
    <a class="btn btn-primary" href="<?= SITE_URL ?>/request-quote.php">Request a Quote</a>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
