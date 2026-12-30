<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';
$industries = db_all('SELECT * FROM industries WHERE is_active=1 ORDER BY sort_order');
$page = db_one("SELECT * FROM pages WHERE slug='industries'");
$meta = seo_meta([
    'title' => 'Equipment by Industry and Application | LABINSTRO GLOBAL',
    'description' => 'Explore laboratory and medical equipment by application and contact Labinstro Global about your facility requirements.',
    'canonical' => SITE_URL . '/industries.php',
]);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'Industries']];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1>Industries we serve</h1>
    <p>Educational, healthcare, research, industrial and government buyers use the same RFQ process with product codes suited to tenders and indenting.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <?= $page['content'] ?? '' ?>
    <div class="industry-grid" style="margin-top:24px">
      <?php foreach ($industries as $ind): ?>
      <article class="industry-card">
        <h3><?= e($ind['name']) ?></h3>
        <p><?= e($ind['description']) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
    <p style="margin-top:24px"><a class="btn btn-primary" href="<?= SITE_URL ?>/request-quote.php">Request a Quote</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
