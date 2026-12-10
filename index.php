<?php
require 'config.php';
// Home page. Shows the ADMIN ribbon only for admin accounts.
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Jasin Mini Zoo</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<section class="hero">
  <?php if (is_admin()): ?>
    <a class="ribbon" href="admin/dashboard.php">ADMIN</a>
  <?php endif; ?>

  <?php include 'partials_nav.php'; ?>

  <h1 class="hero-title">JASIN MINI ZOO</h1>

  <div class="hero-buttons">
    <a href="book_ticket.php" class="btn-lime">ZOO TICKET</a>
    <a href="<?= is_logged_in() ? 'profile.php' : 'login.php' ?>" class="btn-dark">PROFILE</a>
  </div>
</section>
</body>
</html>
