<?php
declare(strict_types=1);
$company = setting('company_name', 'LABINSTRO GLOBAL');
?>
</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <h3><?= e($company) ?></h3>
      <p><?= e(setting('footer_text', 'International supplier and exporter of scientific instruments, laboratory equipment, hospital & medical equipment, glassware, plasticware and educational laboratory solutions.')) ?></p>
      <p class="footer-address"><?= nl2br(e(setting('address', ''))) ?></p>
    </div>
    <div>
      <h4>Catalogue</h4>
      <ul>
        <li><a href="<?= SITE_URL ?>/products.php">All Products</a></li>
        <?php foreach (array_slice(categories_nav(), 0, 8) as $c): ?>
        <li><a href="<?= SITE_URL ?>/<?= e($c['slug']) ?>/"><?= e($c['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h4>Company</h4>
      <ul>
        <li><a href="<?= SITE_URL ?>/about.php">About Us</a></li>
        <li><a href="<?= SITE_URL ?>/export.php">Export Capabilities</a></li>
        <li><a href="<?= SITE_URL ?>/industries.php">Industries We Serve</a></li>
        <li><a href="<?= SITE_URL ?>/distributor.php">Become a Distributor</a></li>
        <li><a href="<?= SITE_URL ?>/catalogues.php">Download Catalogue</a></li>
        <li><a href="<?= SITE_URL ?>/worldwide.php">Worldwide Presence</a></li>
        <li><a href="<?= SITE_URL ?>/blog.php">Knowledge Center</a></li>
        <li><a href="<?= SITE_URL ?>/contact/">Contact</a></li>
      </ul>
    </div>
    <div>
      <h4>Export Markets</h4>
      <ul>
        <?php foreach (array_slice(region_list_public(), 0, 8) as $r): ?>
        <li><a href="<?= SITE_URL ?>/<?= e($r['slug']) ?>/"><?= e($r['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="footer-cta">
        <a class="btn btn-primary" href="<?= SITE_URL ?>/request-quote.php">Request a Quote</a>
        <a class="btn btn-outline-light" href="<?= SITE_URL ?>/distributor.php">Partner With Us</a>
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container footer-bottom__inner">
      <p><?= e(setting('copyright_text', '© LABINSTRO GLOBAL. All rights reserved.')) ?></p>
      <p>
        <a href="<?= SITE_URL ?>/privacy-policy/">Privacy Policy</a>
        <a href="<?= SITE_URL ?>/terms/">Terms &amp; Conditions</a>
        <a href="<?= SITE_URL ?>/shipping-export-policy/">Shipping &amp; Export Policy</a>
      </p>
    </div>
  </div>
</footer>
<script src="<?= SITE_URL ?>/assets/js/main.js" defer></script>
</body>
</html>
