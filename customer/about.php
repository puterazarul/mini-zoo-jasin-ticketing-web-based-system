<?php
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>About Us - Jasin Mini Zoo</title>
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
  .about-hero {
    position: relative;
    min-height: 400px;
    background:
      linear-gradient(180deg, rgba(16, 26, 7, 0.35) 0%, rgba(16, 26, 7, 0.48) 100%),
      url('https://images.unsplash.com/photo-1511885663737-eea53f6d6187?auto=format&fit=crop&w=1500&q=80') center 28% / cover no-repeat;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding-bottom: 85px;
    overflow: hidden;
  }
  .about-hero-title {
    font-family: 'Anton', 'Oswald', sans-serif;
    font-size: clamp(46px, 6vw, 72px);
    color: #ffffff;
    text-align: center;
    letter-spacing: 1.5px;
    margin: auto 0;
    padding: 36px 20px 10px;
    text-shadow: 0 4px 18px rgba(0, 0, 0, 0.45);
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
    height: 75px;
    display: block;
  }

  /* Two-Column Story Section */
  .about-main {
    max-width: 1040px;
    margin: 0 auto;
    padding: 36px 28px 64px;
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 42px;
    align-items: center;
  }
  .about-text-col h2 {
    font-family: 'Oswald', sans-serif;
    font-size: clamp(32px, 4vw, 44px);
    font-weight: 700;
    color: #3d352e;
    margin: 0 0 16px;
    letter-spacing: 0.5px;
    text-align: center;
  }
  .about-text-col p {
    font-family: 'Oswald', sans-serif;
    font-size: 18px;
    font-weight: 600;
    line-height: 1.55;
    color: #463f38;
    text-align: center;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin: 0 0 24px;
  }
  .about-highlights {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-top: 10px;
  }
  .mini-stat {
    background: #ffffff;
    border: 1.5px solid #dce5ca;
    border-radius: 14px;
    padding: 14px 10px;
    text-align: center;
  }
  .mini-stat strong {
    display: block;
    font-family: 'Oswald', sans-serif;
    font-size: 22px;
    color: #4e8121;
  }
  .mini-stat span {
    font-size: 11.5px;
    font-weight: 700;
    color: #55634d;
  }
  .about-photo-frame {
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 12px 28px rgba(24, 39, 14, 0.14);
    border: 4px solid #ffffff;
  }
  .about-photo-frame img {
    width: 100%;
    height: 310px;
    object-fit: cover;
    display: block;
  }

  /* Mission Strip */
  .mission-band {
    background: #172b0c;
    color: #ffffff;
    padding: 46px 24px;
    text-align: center;
  }
  .mission-inner {
    max-width: 960px;
    margin: 0 auto;
  }
  .mission-pill {
    display: inline-block;
    background: #274415;
    border: 1px solid #4c7a28;
    color: #b5f324;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1px;
    padding: 4px 14px;
    border-radius: 999px;
    margin-bottom: 10px;
  }
  .mission-inner h3 {
    font-family: 'Oswald', sans-serif;
    font-size: 30px;
    margin: 0 0 10px;
  }
  .mission-inner p {
    max-width: 680px;
    margin: 0 auto 24px;
    font-size: 14.5px;
    line-height: 1.6;
    color: #c6d6be;
  }
  .btn-lime-pill {
    display: inline-block;
    background: #b5f324;
    color: #111c03;
    border-radius: 999px;
    padding: 12px 28px;
    font-size: 13px;
    font-weight: 800;
    text-decoration: none;
  }

  @media (max-width: 820px) {
    .about-main { grid-template-columns: 1fr; gap: 26px; }
  }
</style>
</head>
<body>

<section class="about-hero">
  <?php include 'partials_nav.php'; ?>
  <h1 class="about-hero-title">ABOUT US</h1>

  <div class="arch-wave">
    <svg viewBox="0 0 1440 90" preserveAspectRatio="none">
      <path fill="#f5f7ec" d="M0,0 Q720,130 1440,0 L1440,90 L0,90 Z"></path>
    </svg>
  </div>
</section>

<section class="about-main">
  <div class="about-text-col">
    <h2>ZOO FOR FAMILIES</h2>
    <p>
      Opened in October 2025, Jasin Mini Zoo is a newly launched, interactive family destination in Jasin, Melaka. It is designed to engage children, the zoo offers immersive, hands-on experiences such as animal petting and bottle-feeding and many activities to the visitors.
    </p>

    <div class="about-highlights">
      <div class="mini-stat">
        <strong>OCT 2025</strong>
        <span>Grand Opening</span>
      </div>
      <div class="mini-stat">
        <strong>30+ SPECIES</strong>
        <span>Friendly Animals</span>
      </div>
      <div class="mini-stat">
        <strong>100% HANDS-ON</strong>
        <span>Feeding &amp; Petting</span>
      </div>
    </div>
  </div>

  <div class="about-photo-frame">
    <img src="assets/image/zoo-bg.jpg" alt="Visitors interacting with capybaras at Jasin Mini Zoo">
  </div>
</section>

<section class="mission-band">
  <div class="mission-inner">
    <div class="mission-pill">OUR PROMISE</div>
    <h3>EDUCATION, CONSERVATION &amp; FAMILY JOY</h3>
    <p>Every visit supports animal welfare, clean habitats, and interactive wildlife learning for children and parents across Melaka.</p>
    <a href="book_ticket.php" class="btn-lime-pill">BOOK YOUR VISIT NOW</a>
  </div>
</section>

</body>
</html>