<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';

init_request();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post('action');
    if ($action === 'add') {
        rfq_add((int)post('product_id'), max(1, (int)post('qty', '1')));
        flash_set('success', 'Product added to RFQ basket.');
        $back = $_SERVER['HTTP_REFERER'] ?? (SITE_URL . '/rfq.php');
        redirect(str_starts_with($back, SITE_URL.'/') ? $back : SITE_URL.'/rfq.php');
    }
    if ($action === 'update' || $action === 'quote') {
        $submitted = $_POST['qty'] ?? [];
        $basket = rfq_basket();
        if (!is_array($submitted) || count($submitted) !== count($basket) || array_diff_key($submitted, $basket)) {
            flash_set('error', 'Your basket changed. Please review it again.');
            redirect(SITE_URL.'/rfq.php');
        }
        foreach ($submitted as $qty) {
            if (!filter_var($qty, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>999999]])) {
                flash_set('error', 'Enter a quantity between 1 and 999999.');
                redirect(SITE_URL.'/rfq.php');
            }
        }
        foreach ($submitted as $id => $qty) {
            rfq_update((int)$id, (int)$qty);
        }
        if ($action === 'quote') redirect(SITE_URL.'/request-quote.php');
        flash_set('success', 'RFQ basket updated.');
        redirect(SITE_URL . '/rfq.php');
    }
    if ($action === 'remove') {
        rfq_remove((int)post('product_id'));
        flash_set('success', 'Product removed from RFQ.');
        redirect(SITE_URL . '/rfq.php');
    }
}

$basket = rfq_basket();
$meta = seo_meta(['title' => 'RFQ Basket | LABINSTRO GLOBAL', 'description' => 'Review selected equipment and quantities before requesting a quotation.', 'robots' => 'noindex,follow', 'canonical' => SITE_URL . '/rfq.php']);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'RFQ Basket']];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1>RFQ basket</h1>
    <p>Add multiple products, set quantities, then submit a quotation request. Prices are not displayed online.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <h2>Selected products</h2>
    <?php if (!$basket): ?>
      <p>Your RFQ basket is empty. <a href="<?= SITE_URL ?>/products.php">Browse the catalogue</a> and choose Add to RFQ.</p>
    <?php else: ?>
      <form method="post">
        <?= csrf_field() ?>
        <div style="overflow-x:auto" role="region" tabindex="0" aria-label="Selected equipment">
        <table class="rfq-table">
          <thead><tr><th>Image</th><th>Product</th><th>Code</th><th>Qty</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($basket as $item): ?>
            <tr>
              <td><img src="<?= e(media_url($item['image'] ?? '')) ?>" alt="<?= e($item['name']) ?>"></td>
              <td><a href="<?= SITE_URL ?>/product/<?= e($item['slug']) ?>/"><?= e($item['name']) ?></a></td>
              <td><?= e($item['product_code']) ?></td>
              <td><input class="qty" type="number" required max="999999" aria-label="Quantity for <?= e($item['name']) ?>" min="1" name="qty[<?= (int)$item['id'] ?>]" value="<?= (int)$item['qty'] ?>"></td>
              <td>
                <button form="rm-<?= (int)$item['id'] ?>" class="btn btn-outline" type="submit">Remove</button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <div class="form-actions">
          <button class="btn btn-outline" name="action" value="update" type="submit">Update quantity</button>
          <button class="btn btn-primary" type="submit" name="action" value="quote">Request a Quote</button>
        </div>
      </form>
      <?php foreach ($basket as $item): ?>
      <form id="rm-<?= (int)$item['id'] ?>" method="post" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="remove">
        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
      </form>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
