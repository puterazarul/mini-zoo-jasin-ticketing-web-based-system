<?php // partials_nav.php - shared top navigation bar ?>
<nav class="navbar">
  <a href="index.php"><img class="logo" src="assets/logo.png" alt="Jasin Mini Zoo"></a>
  <a href="index.php">HOME</a>
  <a href="about.php">ABOUT US</a>
  <a href="activities.php">ACTIVITIES</a>
  <a href="visitor_guide.php">VISITOR GUIDE</a>
  <a href="exhibit.php">EXHIBIT</a>
  <?php if (is_logged_in()): ?>
    <a href="profile.php">PROFILE</a>
  <?php else: ?>
    <a href="login.php">JOIN</a>
  <?php endif; ?>
  <a href="book_ticket.php" class="btn-book">BOOK TICKET</a>
</nav>