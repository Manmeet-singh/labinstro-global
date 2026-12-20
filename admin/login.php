<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
if (admin_logged_in()) {
    redirect(SITE_URL . '/admin/dashboard.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $user = post('username');
    $pass = post('password');
    if (admin_login($user, $pass)) {
        redirect(SITE_URL . '/admin/dashboard.php');
    }
    $error = 'Invalid credentials.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin login | LABINSTRO GLOBAL</title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-login">
  <div class="box">
    <h1>LABINSTRO GLOBAL</h1>
    <p>Admin panel</p>
    <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label>Username or email</label>
      <input name="username" required autocomplete="username">
      <label>Password</label>
      <input type="password" name="password" required autocomplete="current-password">
      <p style="margin-top:16px"><button class="btn" type="submit">Sign in</button></p>
    </form>
    <a href="recovery.php">Forgot Password?</a>
  </div>
</body>
</html>
