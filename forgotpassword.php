<?php
require 'config.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

// XAMPP has no mail server, so in DEV_MODE the reset link is displayed on screen.
// Set to false on a live server with SMTP / mail() configured.
$DEV_MODE = true;

$sent = false;
$devLink = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!csrf_check()) {
        $error = 'Invalid session. Please refresh and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $conn->prepare('SELECT CUS_ID FROM CUSTOMER WHERE CUS_EMAIL = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user && $DEV_MODE) {
            $error = 'No account found with that email address. Please sign up first.';
        } else {
            if ($user) {
                $conn->query("CREATE TABLE IF NOT EXISTS `password_resets` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `CUS_ID` VARCHAR(10) NOT NULL,
                    `token_hash` VARCHAR(64) NOT NULL,
                    `expires_at` DATETIME NOT NULL,
                    FOREIGN KEY (`CUS_ID`) REFERENCES `CUSTOMER`(`CUS_ID`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $token = bin2hex(random_bytes(32));          // sent in the reset link
                $hash  = hash('sha256', $token);             // only the hash is stored

                $del = $conn->prepare('DELETE FROM password_resets WHERE CUS_ID = ?');
                $del->bind_param('s', $user['CUS_ID']);
                $del->execute();

                $ins = $conn->prepare('INSERT INTO password_resets (CUS_ID, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))');
                $ins->bind_param('ss', $user['CUS_ID'], $hash);
                $ins->execute();

                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $base   = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
                $link   = $base . '/resetpassword.php?token=' . $token;

                if ($DEV_MODE) {
                    $devLink = $link;
                } else {
                    @mail(
                        $email,
                        'Jasin Mini Zoo - Reset your password',
                        "Click the link below to reset your password (valid for 1 hour):\n\n$link\n\nIf you did not request this, ignore this email.",
                        "From: no-reply@jasinminizoo.local"
                    );
                }
            }
            $sent = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Forgot Password | Jasin Mini Zoo</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
  <div class="login-card">
    <h1>Forgot Password</h1>

    <?php if ($sent): ?>
      <div class="success-bar">If that email is registered, a reset link has been sent.</div>
      <?php if ($devLink): ?>
        <div class="dev-box">
          <b>DEV MODE</b> (no mail server on XAMPP). Use this link:<br>
          <a href="<?= e($devLink) ?>"><?= e($devLink) ?></a>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <p class="muted">Enter your email and we’ll send you a link to reset your password.</p>
      <form method="post" action="forgotpassword.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label for="email">EMAIL</label>
        <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        <?php if ($error): ?><div class="error-bar"><?= e(strtoupper($error)) ?></div><?php endif; ?>
        <button type="submit" class="btn-login" style="margin-top:14px">Send reset link</button>
      </form>
    <?php endif; ?>

    <p class="muted"><a href="login.php"><b>← Back to login</b></a></p>
  </div>
</body>
</html>