<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';

init_request();
$deliveryHint = '';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && is_string($_GET['destination'] ?? null)) {
    $cityGuides = require __DIR__.'/includes/uae-cities.php';
    if (isset($cityGuides[$_GET['destination']])) {
        $deliveryHint = $cityGuides[$_GET['destination']]['name'].', UAE';
        if ($_GET['destination'] === 'dubai') {
            $deliveryHint = match ($_GET['handover'] ?? '') {
                'campus' => 'Campus delivery, Dubai, UAE',
                'jebel-ali' => 'Pickup at Jebel Ali, Dubai, UAE',
                default => $deliveryHint,
            };
        }
    }
}
$rangeHint = '';
if (is_string($_GET['range'] ?? null)) {
    $guides = require __DIR__.'/includes/catalogue-guides.php';
    if (isset($guides[$_GET['range']])) {
        $rangeHint = explode(' | ', $guides[$_GET['range']][0])[0];
    }
}
$prefill = (int)get('product');
if ($prefill && $_SERVER['REQUEST_METHOD']==='GET' && !isset(rfq_basket()[$prefill])) {
    rfq_add($prefill, 1);
}
$done = $_SESSION['receipt'] ?? null;
unset($_SESSION['receipt']);
$basket = rfq_basket();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = post('full_name');
    $company = post('company_name');
    $country = post('country');
    $email = post('email');
    $errors = [];
    if ($name === '' || $company === '' || $country === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please complete name, company, country and a valid email.';
    }
    // Use only products from the server-side basket. Keep older forms working.
    if (isset($_POST['basket_review']) || isset($_POST['basket_qty'])) {
        $quantities = $_POST['basket_qty'] ?? [];
        if (!is_array($quantities) || count($quantities) !== count($basket)) {
            $errors[] = 'Your basket changed. Please review the products before submitting.';
        } else {
            foreach ($basket as $key => $line) {
                $qty = filter_var($quantities[$line['id']] ?? null, FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1, 'max_range' => 999999]]);
                if ($qty === false) {
                    $errors[] = 'Review the basket and enter a quantity from 1 to 999999 for each item.';
                    break;
                }
                $basket[$key]['qty'] = $qty;
            }
        }
    }
    $freeQty = filter_var(post('quantity', '1'), FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 999999]]);
    if (post('product_details') !== '' && $freeQty === false) {
        $errors[] = 'Enter a quantity from 1 to 999999 for the additional product.';
    }
    if (!$basket && post('product_details') === '') {
        $errors[] = 'Add products to the RFQ basket or describe the items required.';
    }
    if (!$errors) {
        $locked = false;
        try {
            $locked = (bool)db_one("SELECT GET_LOCK('labinstro_rfq_number',5) AS acquired")['acquired'];
            if (!$locked) throw new RuntimeException();
            db()->beginTransaction();
            $num = next_rfq_number();
            db_exec('INSERT INTO rfq_requests (rfq_number,full_name,company_name,country,city,email,phone,whatsapp,delivery_destination,specifications_required,message,source_url,source_page,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                $num, $name, $company, $country, post('city'), $email, post('phone'), post('whatsapp'),
                post('delivery_destination'), post('specifications_required'), post('message'),
                source_url(), post('source_page', 'request-quote'), 'new'
            ]);
            $rfqId = (int)db_insert_id();
            foreach ($basket as $item) {
                db_exec('INSERT INTO rfq_items (rfq_id,product_id,product_name,product_code,quantity) VALUES (?,?,?,?,?)', [
                    $rfqId, $item['id'], $item['name'], $item['product_code'], $item['qty']
                ]);
            }
            if (post('product_details') !== '') {
                db_exec('INSERT INTO rfq_items (rfq_id,product_id,product_name,product_code,quantity,notes) VALUES (?,?,?,?,?,?)', [
                    $rfqId, null, post('product_details'), '', $freeQty, 'Free-text line'
                ]);
            }
            db()->commit();
        } catch (Throwable $error) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('RFQ write failed: '.$error->getCode());
            $errors[] = 'Could not save this request. Please check your details and retry.';
        } finally {
            if ($locked) db_one("SELECT RELEASE_LOCK('labinstro_rfq_number')");
        }
    }
    if (!$errors) {
        require_once __DIR__.'/includes/enquiry-status.php';
        $lines = [];
        foreach ($basket as $item) {
            $lines[] = $item['qty'].' × '.$item['name'].' ('.$item['product_code'].')';
        }
        if (post('product_details')!=='') $lines[] = $freeQty.' × '.post('product_details');
        require_once __DIR__.'/includes/partners.php';
        va_track(null,$rfqId);
        partner_capture('RFQ',$rfqId,$email);
        notify_sales('RFQ', $rfqId, 'New RFQ '.$num,
            enquiry_details([
                'RFQ'=>$num, 'Name'=>$name, 'Company'=>$company, 'Country'=>$country,
                'City'=>post('city'), 'Email'=>$email, 'Phone'=>post('phone'), 'WhatsApp'=>post('whatsapp'),
                'Delivery destination'=>post('delivery_destination'), 'Items'=>"\n".implode("\n",$lines),
                'Specifications'=>post('specifications_required'), 'Message'=>post('message')
            ]));
        rfq_clear();
        $_SESSION['receipt'] = $num;
        redirect(SITE_URL.'/request-quote.php');
    } else {
        flash_set('error', implode(' ', $errors));
    }
}
$meta = seo_meta(['title' => 'Request a Quote | LABINSTRO GLOBAL', 'description' => 'Submit an RFQ for scientific and laboratory equipment export.', 'canonical' => SITE_URL . '/request-quote.php']);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>'Request a Quote']];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <h1>Request a quote</h1>
    <p>Institutional and export quotations against product codes, quantities and delivery destination.</p>
  </div>
</section>
<section class="section">
  <div class="container" style="max-width:860px">
    <?php if ($done): ?>
      <script>
        if (typeof window.gtag === 'function') {
          window.gtag('event', 'generate_lead', {form_type: 'quote_request'});
        }
      </script>
      <div class="alert alert-success">
        <strong>RFQ received.</strong> Your reference is <strong><?= e($done) ?></strong>. Keep this number for follow-up with the export desk.
      </div>
      <p><a class="btn btn-primary" href="<?= SITE_URL ?>/products.php">Continue browsing</a></p>
    <?php else: ?>
      <?php if ($basket): ?>
        <p><?= count($basket) ?> product line(s) in your <a href="<?= SITE_URL ?>/rfq.php">RFQ basket</a>.</p>
      <?php endif; ?>
      <h2><?= $basket ? 'Review items and enter your details' : 'Your contact and equipment details' ?></h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="source_url" value="<?= e(current_url()) ?>">
        <input type="hidden" name="source_page" value="request-quote">
        <input type="hidden" name="basket_review" value="1">
        <?php foreach ($basket as $line): ?>
          <div class="form-row">
            <label for="qty-<?= (int)$line['id'] ?>"><?= e($line['name']) ?> (<?= e((string)$line['product_code']) ?>) · Quantity</label>
            <input id="qty-<?= (int)$line['id'] ?>" name="basket_qty[<?= (int)$line['id'] ?>]" type="number" min="1" max="999999" required value="<?= (int)$line['qty'] ?>">
          </div>
        <?php endforeach; ?>
        <div class="form-row">
          <div><label for="rfq-full_name">Full name *</label><input name="full_name" id="rfq-full_name" autocomplete="name" required value="<?= e(post('full_name')) ?>"></div>
          <div><label for="rfq-company_name">Company name *</label><input name="company_name" id="rfq-company_name" autocomplete="organization" required value="<?= e(post('company_name')) ?>"></div>
        </div>
        <div class="form-row">
          <div><label for="rfq-country">Country *</label><input name="country" id="rfq-country" autocomplete="country-name" required value="<?= e(post('country')) ?>"></div>
          <div><label for="rfq-city">City</label><input name="city" id="rfq-city" autocomplete="address-level2" value="<?= e(post('city')) ?>"></div>
        </div>
        <div class="form-row">
          <div><label for="rfq-email">Email *</label><input type="email" name="email" id="rfq-email" autocomplete="email" required value="<?= e(post('email')) ?>"></div>
          <div><label for="rfq-phone">Phone</label><input name="phone" id="rfq-phone" autocomplete="tel" type="tel" value="<?= e(post('phone')) ?>"></div>
        </div>
        <div class="form-row">
          <div><label for="rfq-whatsapp">WhatsApp</label><input name="whatsapp" id="rfq-whatsapp" autocomplete="off" type="tel" value="<?= e(post('whatsapp')) ?>"></div>
          <div><label for="rfq-delivery_destination">Delivery destination</label><input name="delivery_destination" id="rfq-delivery_destination" placeholder="City, postal code or port, country" value="<?= e(post('delivery_destination', $deliveryHint)) ?>"></div>
        </div>
        <label for="rfq-product_details">Product details (if not using the basket)</label>
        <textarea name="product_details" id="rfq-product_details"><?= e(post('product_details', $rangeHint)) ?></textarea>
        <div class="form-row">
          <div><label for="rfq-quantity">Quantity (free-text line)</label><input type="number" name="quantity" id="rfq-quantity" min="1" max="999999" value="<?= e(post('quantity','1')) ?>"></div>
          <div></div>
        </div>
        <label for="rfq-specifications_required">Specifications required</label>
        <textarea name="specifications_required" id="rfq-specifications_required"><?= e(post('specifications_required')) ?></textarea>
        <label for="rfq-message">Message</label>
        <textarea name="message" id="rfq-message"><?= e(post('message')) ?></textarea>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit">Submit RFQ</button>
          <a class="btn btn-outline" href="<?= SITE_URL ?>/rfq.php">Edit basket</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
