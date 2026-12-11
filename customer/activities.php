<?php
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$activities = [
    [
        'title' => 'Bottle Feeding',
        'time'  => '10:30 AM & 3:30 PM',
        'desc'  => 'Feed friendly baby goats and lambs with warm milk bottles under keeper guidance.',
        'img'   => 'https://images.unsplash.com/photo-1524024973431-2ad916746881?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'title' => 'ATV Jungle Trail',
        'time'  => '9:30 AM – 5:30 PM',
        'desc'  => 'Ride an all-terrain quad bike along our guided outdoor forest track.',
        'img'   => 'https://images.unsplash.com/photo-1558981806-ec527fa84c39?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'title' => 'Hedgehog Petting',
        'time'  => '11:00 AM – 4:30 PM',
        'desc'  => 'Gently hold and learn about African pygmy hedgehogs in our indoor petting corner.',
        'img'   => 'https://images.unsplash.com/photo-1584553421349-3557471bed79?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'title' => 'Horse & Pony Ride',
        'time'  => '10:00 AM – 5:00 PM',
        'desc'  => 'Enjoy a safe, supervised paddock ride for both children and adult visitors.',
        'img'   => 'https://images.unsplash.com/photo-1553284965-83fd3e82fa5a?auto=format&fit=crop&w=700&q=80',
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Activities - Jasin Mini Zoo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: #f5f7ec;
    color: #162210;
    overflow-x: hidden;
    overflow-y: auto !important;
  }

  /* Shared Pill Navbar Styling */
  .jmz-nav-wrap { padding: 16px 24px 0; position: relative; z-index: 30; }
  .jmz-navbar {
    max-width: 980px; margin: 0 auto; background: rgba(255, 255, 255, 0.96);
    border-radius: 999px; padding: 7px 12px 7px 22px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.16);
  }
  .jmz-brand img { height: 40px; }
  .jmz-links { gap: 20px; }
  .jmz-links a {
    font-family: 'Plus Jakarta Sans', sans-serif; font-size: 12.5px;
    font-weight: 800; letter-spacing: 0.3px; color: #1c2418;
  }
  .jmz-links a.active { color: #65a30d; }
  .jmz-book-btn {
    background: #b5f324; border: 1.5px solid #659900; border-radius: 999px;
    padding: 8px 20px; font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 12px; font-weight: 800; letter-spacing: 0.4px; color: #142103;
  }

  /* Arched Hero Banner */
  .act-hero {
    position: relative;
    min-height: 410px;
    background:
      linear-gradient(180deg, rgba(24, 18, 10, 0.38) 0%, rgba(24, 18, 10, 0.52) 100%),
      url('https://images.unsplash.com/photo-1558981806-ec527fa84c39?auto=format&fit=crop&w=1500&q=80') center 45% / cover no-repeat;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding-bottom: 110px;
    overflow: hidden;
  }
  .act-hero-title {
    font-family: 'Anton', 'Oswald', sans-serif;
    font-size: clamp(46px, 6vw, 72px);
    color: #ffffff;
    text-align: center;
    letter-spacing: 1.5px;
    margin: auto 0;
    padding: 34px 20px 10px;
    text-shadow: 0 4px 18px rgba(0, 0, 0, 0.5);
    z-index: 5;
  }
  .arch-wave {
    position: absolute;
    bottom: -1px;
    left: 0;
    width: 100%;
    line-height: 0;
    pointer-events: none;
  }
  .arch-wave svg {
    width: 100%;
    height: 85px;
    display: block;
  }

  /* 4 Tall Vertical Activity Cards */
  .activities-wrap {
    max-width: 1060px;
    margin: -58px auto 0;
    padding: 0 24px 64px;
    position: relative;
    z-index: 10;
  }
  .activities-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
  }
  .act-card {
    position: relative;
    height: 360px;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 12px 26px rgba(24, 39, 14, 0.16);
    background: #1e2918;
    transition: transform 0.22s ease, box-shadow 0.22s ease;
  }
  .act-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 18px 34px rgba(24, 39, 14, 0.22);
  }
  .act-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.35s ease;
  }
  .act-card:hover img {
    transform: scale(1.05);
  }
  .act-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(0,0,0,0.02) 45%, rgba(14, 24, 8, 0.88) 100%);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 18px;
    color: #ffffff;
  }
  .act-time-pill {
    align-self: flex-start;
    background: #b5f324;
    color: #142103;
    font-size: 10.5px;
    font-weight: 800;
    padding: 3px 10px;
    border-radius: 999px;
    margin-bottom: 8px;
  }
  .act-overlay h3 {
    font-family: 'Oswald', sans-serif;
    font-size: 22px;
    margin: 0 0 4px;
    letter-spacing: 0.4px;
  }
  .act-overlay p {
    font-size: 12px;
    line-height: 1.45;
    color: #e2ebd9;
    margin: 0;
  }

  .act-cta-bar {
    margin-top: 38px;
    background: #172b0c;
    color: #ffffff;
    border-radius: 18px;
    padding: 24px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
  }
  .act-cta-bar h3 {
    font-family: 'Oswald', sans-serif;
    font-size: 24px;
    margin: 0 0 4px;
  }
  .act-cta-bar p {
    margin: 0;
    font-size: 13.5px;
    color: #c2d3b8;
  }
  .btn-lime-pill {
    background: #b5f324;
    color: #111c03;
    border-radius: 999px;
    padding: 12px 26px;
    font-size: 13px;
    font-weight: 800;
    text-decoration: none;
    white-space: nowrap;
  }

  @media (max-width: 920px) {
    .activities-grid { grid-template-columns: repeat(2, 1fr); }
  }
  @media (max-width: 540px) {
    .activities-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<section class="act-hero">
  <?php include 'partials_nav.php'; ?>
  <h1 class="act-hero-title">ACTIVITIES</h1>

  <div class="arch-wave">
    <svg viewBox="0 0 1440 90" preserveAspectRatio="none">
      <path fill="#f5f7ec" d="M0,0 Q720,130 1440,0 L1440,90 L0,90 Z"></path>
    </svg>
  </div>
</section>

<div class="activities-wrap">
  <div class="activities-grid">
    <?php foreach ($activities as $act): ?>
      <div class="act-card">
        <img src="<?= htmlspecialchars($act['img']) ?>"
             onerror="this.src='assets/image/zoo-bg.jpg'"
             alt="<?= htmlspecialchars($act['title']) ?>">
        <div class="act-overlay">
          <span class="act-time-pill"><?= htmlspecialchars($act['time']) ?></span>
          <h3><?= htmlspecialchars($act['title']) ?></h3>
          <p><?= htmlspecialchars($act['desc']) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="act-cta-bar">
    <div>
      <h3>READY FOR AN INTERACTIVE DAY OUT?</h3>
      <p>Grab your entry pass online and join any of our daily feeding and adventure sessions.</p>
    </div>
    <a href="book_ticket.php" class="btn-lime-pill">BUY TICKET NOW</a>
  </div>
</div>

</body>
</html>