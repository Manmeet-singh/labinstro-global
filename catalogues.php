<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';
$cats = db_all('SELECT * FROM catalogues WHERE is_active=1 ORDER BY sort_order');
$meta = seo_meta([
    'title' => 'Download Catalogue | LABINSTRO GLOBAL',
    'description' => 'Download category catalogues for hospital equipment, glassware, physics, chemistry, biology, instruments, furniture and educational equipment.',
    'canonical' => SITE_URL . '/catalogues.php',
]);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'Download Catalogue']];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1>Download catalogue</h1>
    <p>Category PDFs are managed from the admin panel. If a file is not yet uploaded, request it by email with your company details.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="card-grid">
      <?php foreach ($cats as $c): ?>
      <article class="info-card" style="padding:18px">
        <h3><?= e($c['title']) ?></h3>
        <p><?= e($c['description']) ?></p>
        <?php if ($c['file_path'] && is_file(ROOT_PATH.'/'.ltrim($c['file_path'],'/'))): ?>
          <a class="btn btn-primary" href="<?= SITE_URL ?>/download-catalogue.php?id=<?= (int)$c['id'] ?>">Download PDF</a>
        <?php else: ?>
          <a class="btn btn-outline" href="<?= SITE_URL ?>/contact.php?subject=<?= rawurlencode('Catalogue request: '.$c['title']) ?>">Request this PDF</a>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
