<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
header('Cache-Control: no-store');
$destination = isset($_GET['security']) ? '/admin/security.php' : '/admin/dashboard.php';
if (admin_logged_in()) {
    redirect(SITE_URL . $destination);
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (isset($_POST['cancel'])) {
        unset($_SESSION['pending'],$_SESSION['challenge']);
    } else {
        $second = isset($_SESSION['pending']);
        $success = $second ? verify_signin(post('code')) : admin_login(post('username'),post('password'));
        if ($success) redirect(SITE_URL . $destination);
        if (http_response_code() === 429) $error = 'Too many attempts. Try again after 15 minutes.';
        elseif ($second) $error = 'Code invalid or expired. Check the code or restart sign-in.';
        elseif (!isset($_SESSION['pending'])) $error = 'Invalid credentials.';
    }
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
      <?php if (isset($_SESSION['pending'])): ?>
      <p>Enter the email code or a backup code. Codes expire after 10 minutes. If mail is delayed, wait one minute before restarting.</p>
      <input name="code" aria-label="Verification code" autocomplete="one-time-code" required>
      <button class="btn">Verify</button>
      <button name="cancel" formnovalidate>Restart sign-in</button>
      <?php else: ?>
      <label>Username or email</label>
      <input name="username" required autocomplete="username">
      <label>Password</label>
      <input type="password" name="password" required autocomplete="current-password">
      <p style="margin-top:16px"><button class="btn" type="submit">Sign in</button></p>
      <?php endif; ?>
    </form>
    <a href="recovery.php">Forgot Password?</a> · <a href="security.php">Login history &amp; 2FA</a>
  </div>
</body>
</html>
