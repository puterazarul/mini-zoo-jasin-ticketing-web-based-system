<?php
require 'config.php';

if (is_logged_in()) { header('Location: index.php'); exit; }

$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!csrf_check() || $email === '' || $password === '') {
        $error = true;
    } else {
        $stmt = $conn->prepare('SELECT CUS_ID, CUS_PASS, CUS_NAME FROM CUSTOMER WHERE CUS_EMAIL = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['CUS_PASS'])) {
            session_regenerate_id(true);
            $_SESSION['CUS_ID']   = $user['CUS_ID'];
            $_SESSION['CUS_NAME'] = $user['CUS_NAME'];
            $_SESSION['user_id']  = $user['CUS_ID'];
            $_SESSION['name']     = $user['CUS_NAME'];
            $_SESSION['role']     = 'customer';

            // Clear any guest cart and temporary booking data from the session
            $_SESSION['cart'] = [];
            unset($_SESSION['visit_date'], $_SESSION['pay_ic_pic'], $_SESSION['otp_pending']);

            header('Location: index.php');
            exit;
        }
        $error = true;   // same message for wrong email or wrong password
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | Jasin Mini Zoo</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
  <div class="login-card">
    <h1>Login</h1>
    <form method="post" action="login.php" autocomplete="on">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <label for="email">EMAIL</label>
      <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>

      <label for="password">PASSWORD</label>
      <input type="password" id="password" name="password" required>
      <a class="forgot" href="forgotpassword.php">Forgot password?</a>

      <?php if (!$error && isset($_GET['registered'])): ?>
        <div class="success-bar">Account created! Please log in.</div>
      <?php elseif (!$error && isset($_GET['reset'])): ?>
        <div class="success-bar">Password updated! Please log in.</div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="error-bar">INVALID EMAIL/PASSWORD</div>
      <?php endif; ?>
      <button type="submit" class="btn-login">Log in</button>
    </form>

    <p class="muted">Don’t have account? <a href="register.php"><b>Sign up</b></a></p>
    <p>Enjoy <span style="color:red; font-weight:bold;">35% discount</span> voucher as a new user</p>

    <p class="muted" style="margin-top: 16px;">
      <a href="index.php" class="btn-login" style="display:block; text-align:center; text-decoration:none; background:#6c757d;">Back to home</a>
    </p>
  </div>
</body>
</html>