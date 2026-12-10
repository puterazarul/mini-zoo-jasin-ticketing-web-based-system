<?php
require 'config.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$validUser = null;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $hash = hash('sha256', $token);
    $stmt = $conn->prepare('SELECT CUS_ID FROM password_resets WHERE token_hash = ? AND expires_at > NOW()');
    $stmt->bind_param('s', $hash);
    $stmt->execute();
    $validUser = $stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validUser) {
    $newPass     = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (!csrf_check()) {
        $error = 'Invalid session. Please refresh and try again.';
    } elseif (strlen($newPass) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($newPass !== $confirmPass) {
        $error = 'Passwords do not match.';
    } else {
        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $cusId   = $validUser['CUS_ID'];

        $upd = $conn->prepare('UPDATE CUSTOMER SET CUS_PASS = ? WHERE CUS_ID = ?');
        $upd->bind_param('ss', $newHash, $cusId);
        $upd->execute();

        $del = $conn->prepare('DELETE FROM password_resets WHERE CUS_ID = ?');
        $del->bind_param('s', $cusId);
        $del->execute();

        header('Location: login.php?reset=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset Password | Jasin Mini Zoo</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
  <div class="login-card">
    <h1>Reset Password</h1>

    <?php if (!$validUser): ?>
      <div class="error-bar">INVALID OR EXPIRED RESET LINK</div>
      <p class="muted"><a href="forgotpassword.php"><b>Request a new reset link</b></a></p>
    <?php else: ?>
      <form method="post" action="resetpassword.php?token=<?= e($token) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <label for="new_password">NEW PASSWORD</label>
        <input type="password" id="new_password" name="new_password" minlength="8" required>

        <label for="confirm_password">CONFIRM PASSWORD</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>

        <?php if ($error): ?><div class="error-bar"><?= e(strtoupper($error)) ?></div><?php endif; ?>
        <button type="submit" class="btn-login" style="margin-top:14px">Update password</button>
      </form>
    <?php endif; ?>

    <p class="muted"><a href="login.php"><b>← Back to login</b></a></p>
  </div>
</body>
</html>