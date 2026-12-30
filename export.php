<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';
$page = db_one("SELECT * FROM pages WHERE slug='export'");
$meta = seo_meta([
    'title' => 'Export Packing, Freight and Documentation | LABINSTRO GLOBAL',
    'description' => 'Review shipping options, export documents and packing requirements for glassware, instruments and laboratory furniture.',
    'canonical' => SITE_URL . '/export.php',
]);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'Export']];
$points = [
    ['International Shipping','Ocean and air freight coordination against agreed Incoterms.'],
    ['Export Packaging','Cartons, crates and inner protection for glassware, furniture and instruments.'],
    ['Bulk Orders','Staggered or single-lot supply for tenders and laboratory fit-outs.'],
    ['Export Documentation','Commercial invoice, packing list and origin documents as agreed.'],
    ['OEM Supply','Factory branding programmes for selected lines.'],
    ['Private Label Supply','Distributor-branded labelling where commercially agreed.'],
    ['Institutional Supply','University, hospital and ministry product lists.'],
    ['Government Projects','Tender-oriented quotations with model matching.'],
    ['Distributor Support','Catalogue files, product codes and RFQ handling.'],
    ['Turnkey Laboratory Projects','Grouped furniture and equipment lists — site engineering remains local.'],
];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1>Delivering Scientific Solutions Worldwide</h1>
    <p>LABINSTRO GLOBAL prepares export shipments for laboratory and hospital equipment buyers who need documentation, packing and a single catalogue relationship.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= SITE_URL ?>/contact.php">Send Export Inquiry</a>
      <a class="btn btn-outline" href="<?= SITE_URL ?>/distributor.php">Become a Distributor</a>
      <a class="btn btn-accent" href="<?= SITE_URL ?>/request-quote.php">Request a Quote</a>
    </div>
  </div>
</section>
<section class="section">
  <div class="container">
    <?= $page['content'] ?? '' ?>
    <div class="why-grid" style="grid-template-columns:repeat(auto-fill,minmax(200px,1fr));margin-top:24px">
      <?php foreach ($points as $pt): ?>
      <article class="why-card"><h3><?= e($pt[0]) ?></h3><p><?= e($pt[1]) ?></p></article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
