<?php
// partials_booking_header.php - top bar + step tracker for all booking pages.
// Set $step (1=Date, 2=Tickets, 3=Cart, 4=Checkout, 5=Confirm) before including.
$step = $step ?? 1;
$steps = [
    1 => ['📅', 'DATE'],
    2 => ['🎟️', 'TICKETS'],
    3 => ['🛒', 'CART'],
    4 => ['💲', 'CHECKOUT'],
    5 => ['🔒', 'CONFIRM'],
];
?>
<header class="bk-topbar">
  <div class="bk-left">
    <?php if (is_logged_in()): ?>
      <a class="pill brown" href="profile.php">PROFILE</a>
    <?php else: ?>
      <a class="pill brown" href="login.php">SIGN-IN</a>
    <?php endif; ?>
    <a class="pill teal" href="index.php">RETURN TO WEBSITE</a>
  </div>
  <div class="bk-right">
    <a class="pill teal" href="tickets.php">TICKETS</a>
    <a class="pill teal" href="cart.php">CART</a>
  </div>
</header>

<ol class="bk-steps">
  <?php foreach ($steps as $n => [$icon, $label]): ?>
    <li class="<?= $n === $step ? 'active' : '' ?>"><span><?= $icon ?></span> <?= $label ?></li>
    <?php if ($n < 5): ?><li class="sep">&gt;</li><?php endif; ?>
  <?php endforeach; ?>
</ol>