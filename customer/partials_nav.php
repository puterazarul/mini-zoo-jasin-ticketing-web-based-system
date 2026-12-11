<?php
$loggedIn = function_exists('is_logged_in')
    ? is_logged_in()
    : (!empty($_SESSION['CUS_ID']) || !empty($_SESSION['user_id']));
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<style>
  .jmz-nav-wrap {
    width: 100%;
    padding: 18px 20px 0;
    box-sizing: border-box;
    position: relative;
    z-index: 50;
  }
  .jmz-navbar {
    max-width: 1120px;
    margin: 0 auto;
    background: #ffffff;
    border-radius: 999px;
    padding: 8px 14px 8px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.16);
  }
  .jmz-brand {
    display: inline-flex;
    align-items: center;
    text-decoration: none;
    flex-shrink: 0;
  }
  .jmz-brand img {
    height: 48px;
    width: auto;
    display: block;
    object-fit: contain;
  }
  .jmz-links {
    display: flex;
    align-items: center;
    gap: 22px;
    flex-wrap: wrap;
    justify-content: center;
  }
  .jmz-links a {
    font-family: 'Oswald', sans-serif;
    font-size: 16px;
    font-weight: 700;
    color: #1a1a1a;
    text-decoration: none;
    letter-spacing: 0.4px;
    transition: color 0.15s ease;
  }
  .jmz-links a:hover,
  .jmz-links a.active {
    color: #4b7f2a;
  }
  .jmz-book-btn {
    background: #b8f527;
    color: #111111;
    border: 1.5px solid #4d6b00;
    border-radius: 999px;
    padding: 9px 24px;
    font-family: 'Oswald', sans-serif;
    font-size: 16px;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
    transition: background 0.15s ease;
  }
  .jmz-book-btn:hover {
    background: #a5e319;
  }
  @media (max-width: 860px) {
    .jmz-navbar {
      border-radius: 20px;
      flex-wrap: wrap;
      justify-content: center;
      padding: 12px 16px;
    }
    .jmz-links {
      gap: 14px;
    }
  }
</style>

<header class="jmz-nav-wrap">
  <nav class="jmz-navbar">
    <a href="index.php" class="jmz-brand">
      <img src="assets/image/logo.png.png" alt="Jasin Mini Zoo">
    </a>

    <div class="jmz-links">
      <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">HOME</a>
      <a href="about.php" class="<?= $currentPage === 'about.php' ? 'active' : '' ?>">ABOUT US</a>
      <a href="activities.php" class="<?= $currentPage === 'activities.php' ? 'active' : '' ?>">ACTIVITIES</a>
      <a href="visitor_guide.php" class="<?= $currentPage === 'visitor_guide.php' ? 'active' : '' ?>">VISITOR GUIDE</a>
      <a href="exhibit.php" class="<?= $currentPage === 'exhibit.php' ? 'active' : '' ?>">EXHIBIT</a>
      <a href="<?= $loggedIn ? 'profile.php' : 'login.php' ?>"
         class="<?= in_array($currentPage, ['profile.php', 'login.php'], true) ? 'active' : '' ?>">PROFILE</a>
    </div>

    <a href="book_ticket.php" class="jmz-book-btn">BUY TICKET</a>
  </nav>
</header>