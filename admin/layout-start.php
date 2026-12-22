<?php
declare(strict_types=1);

/** @var string $adminTitle */

$admin = current_admin();

function nav_active(string $file): string
{
    $here = basename($_SERVER['SCRIPT_NAME'] ?? '');
    return $here === $file ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title><?= e($adminTitle ?? 'Admin') ?> | LABINSTRO GLOBAL</title>

<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
<link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.svg">

</head>

<body class="admin">

<div class="admin-shell">

  <aside class="admin-side">

    <h1>LABINSTRO Admin</h1>

    <a
      class="<?= nav_active('dashboard.php') ?>"
      href="dashboard.php">
      Dashboard
    </a>


    <a class="<?= nav_active('website-audit.php') ?>" href="website-audit.php">Website Audit &amp; SEO Manager</a>
    <?php if (in_array($admin['role']??'', ['admin','superadmin'], true)): ?>
    <a class="<?= nav_active('visitors.php') ?>" href="visitors.php">Visitor Analytics</a>
    <a class="<?= nav_active('affiliates.php') ?>" href="affiliates.php">Affiliate Partners</a>
    <?php endif; ?>
    <a class="<?= nav_active('follow-ups.php') ?>" href="follow-ups.php">Enquiry Follow-ups</a>

    <div class="grp">Catalogue</div>

    <a
      class="<?= nav_active('products.php') || nav_active('product-edit.php') ? 'active' : '' ?>"
      href="products.php">
      Products
    </a>

    <a
      class="<?= nav_active('category-images.php') ?>"
      href="category-images.php">
      Bulk Image Upload
    </a>

    <a
      class="<?= nav_active('ai-bulk-import.php') ?>"
      href="ai-bulk-import.php">
      AI Bulk Product Import
    </a>

    <a
      class="<?= nav_active('products-bulk-add.php') ?>"
      href="products-bulk-add.php">
      Bulk Add Product
    </a>

    <a
      class="<?= nav_active('categories.php') ?>"
      href="categories.php">
      Categories
    </a>

    <a
      class="<?= nav_active('subcategories.php') ?>"
      href="subcategories.php">
      Subcategories
    </a>

    <a
      class="<?= nav_active('sub-subcategories.php') ?>"
      href="sub-subcategories.php">
      Sub-Sub Categories
    </a>

    <a
      class="<?= nav_active('catalogues.php') ?>"
      href="catalogues.php">
      Catalogues
    </a>


    <div class="grp">Leads</div>

    <a
      class="<?= nav_active('rfqs.php') || nav_active('rfq-view.php') ? 'active' : '' ?>"
      href="rfqs.php">
      RFQs
    </a>

    <a
      class="<?= nav_active('inquiries.php') ?>"
      href="inquiries.php">
      Contact inquiries
    </a>

    <a
      class="<?= nav_active('distributors.php') ?>"
      href="distributors.php">
      Distributors
    </a>


    <div class="grp">Content</div>

    <a
      class="<?= nav_active('homepage.php') ?>"
      href="homepage.php">
      Homepage
    </a>

    <a
      class="<?= nav_active('pages.php') ?>"
      href="pages.php">
      Pages / CMS
    </a>

    <a
      class="<?= nav_active('blogs.php') ?>"
      href="blogs.php">
      Blog
    </a>

    <a
      class="<?= nav_active('banners.php') ?>"
      href="banners.php">
      Banners
    </a>


    <div class="grp">SEO</div>

    <a
      class="<?= nav_active('seo.php') ?>"
      href="seo.php">
      SEO dashboard
    </a>

    <a
      class="<?= nav_active('worldwide-seo.php') ?>"
      href="worldwide-seo.php">
      Worldwide SEO
    </a>

    <a
      class="<?= nav_active('redirects.php') ?>"
      href="redirects.php">
      Redirects
    </a>


    <div class="grp">System</div>

    <a
      class="<?= nav_active('settings.php') ?>"
      href="settings.php">
      Settings
    </a>

    <a
      class="<?= nav_active('analytics.php') ?>"
      href="analytics.php">
      Analytics &amp; verification
    </a>

    <a
      class="<?= nav_active('users.php') ?>"
      href="users.php">
      Admin users
    </a>

    <a href="logout.php">
      Logout
    </a>

  </aside>


  <div class="admin-main">

    <div class="admin-top">

      <h2 style="margin:0">
        <?= e($adminTitle ?? 'Dashboard') ?>
      </h2>

      <div>
        <?= e($admin['name'] ?? '') ?>
        &middot;
        <a
          href="<?= SITE_URL ?>/"
          target="_blank"
          rel="noopener">
          View site
        </a>
      </div>

    </div>


    <?php
    $f = flash_get();

    if ($f):
    ?>

      <div class="alert <?= $f['type'] === 'success' ? 'ok' : 'err' ?>">
        <?= e($f['msg']) ?>
      </div>

    <?php endif; ?>