<?php
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$forecast = [
    ['day' => 'SUN', 'date' => '1', 'icon' => '&#9728;&#65039;', 'rain' => '45%', 'low' => '24°', 'high' => '31°', 'bar' => '68%'],
    ['day' => 'MON', 'date' => '2', 'icon' => '&#9925;',         'rain' => '45%', 'low' => '24°', 'high' => '31°', 'bar' => '68%'],
    ['day' => 'TUE', 'date' => '3', 'icon' => '&#9925;',         'rain' => '50%', 'low' => '24°', 'high' => '31°', 'bar' => '68%'],
    ['day' => 'WED', 'date' => '4', 'icon' => '&#9729;&#65039;', 'rain' => '50%', 'low' => '23°', 'high' => '30°', 'bar' => '62%'],
    ['day' => 'THU', 'date' => '5', 'icon' => '&#127783;&#65039;','rain' => '55%', 'low' => '23°', 'high' => '30°', 'bar' => '62%'],
    ['day' => 'FRI', 'date' => '6', 'icon' => '&#9925;',         'rain' => '65%', 'low' => '23°', 'high' => '28°', 'bar' => '55%'],
];

$visitorStats = [
    ['day' => 'Monday',    'count' => 45,  'pct' => 32],
    ['day' => 'Tuesday',   'count' => 49,  'pct' => 35],
    ['day' => 'Wednesday', 'count' => 53,  'pct' => 38],
    ['day' => 'Thursday',  'count' => 57,  'pct' => 41],
    ['day' => 'Friday',    'count' => 70,  'pct' => 50],
    ['day' => 'Saturday',  'count' => 121, 'pct' => 86],
    ['day' => 'Sunday',    'count' => 134, 'pct' => 96],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Plan Your Day - Jasin Mini Zoo</title>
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
    max-width: 980px; margin: 0 auto; background: #ffffff;
    border-radius: 999px; padding: 7px 12px 7px 22px;
    border: 1.5px solid #cbd5c0;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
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

  .plan-container {
    max-width: 1060px;
    margin: 0 auto;
    padding: 28px 24px 60px;
  }
  .plan-heading {
    font-family: 'Oswald', sans-serif;
    font-size: clamp(34px, 4.5vw, 46px);
    font-weight: 700;
    color: #3d352e;
    text-align: center;
    margin: 0 0 28px;
    letter-spacing: 0.8px;
  }

  /* 3-Column Dashboard Grid */
  .plan-grid {
    display: grid;
    grid-template-columns: 280px 1fr 330px;
    gap: 24px;
    align-items: start;
  }

  /* Left Weather Card */
  .weather-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 22px 20px;
    box-shadow: 0 8px 24px rgba(24, 39, 14, 0.07);
    border: 1px solid #e6eedb;
  }
  .weather-top {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding-bottom: 16px;
    border-bottom: 1px solid #eef2e6;
    margin-bottom: 14px;
  }
  .weather-moon {
    font-size: 32px;
  }
  .weather-temp {
    font-size: 34px;
    font-weight: 800;
    color: #1e293b;
    line-height: 1;
  }
  .weather-desc {
    font-size: 11px;
    color: #64748b;
    line-height: 1.4;
  }
  .weather-desc strong {
    display: block;
    color: #334155;
    font-size: 12px;
  }
  .forecast-row {
    display: grid;
    grid-template-columns: 36px 28px 46px 26px 1fr 26px;
    align-items: center;
    gap: 6px;
    padding: 7px 0;
    font-size: 12px;
    color: #334155;
  }
  .f-day {
    line-height: 1.1;
    font-weight: 700;
    font-size: 10.5px;
    color: #64748b;
  }
  .f-day span {
    display: block;
    font-size: 12px;
    color: #1e293b;
  }
  .f-rain {
    font-size: 11px;
    color: #0284c7;
    font-weight: 600;
  }
  .f-temp {
    font-size: 11.5px;
    font-weight: 700;
    text-align: center;
  }
  .f-bar-track {
    height: 5px;
    background: #e2e8f0;
    border-radius: 99px;
    overflow: hidden;
  }
  .f-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #93c5fd, #60a5fa);
    border-radius: 99px;
  }

  /* Middle Column: Opening Hours + Ticket CTA */
  .middle-col {
    display: flex;
    flex-direction: column;
    gap: 28px;
  }
  .hours-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 24px 26px;
    box-shadow: 0 8px 24px rgba(24, 39, 14, 0.07);
    border: 1px solid #e6eedb;
  }
  .hours-title-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 18px;
  }
  .open-sign {
    background: #5b6abf;
    color: #ffffff;
    font-family: 'Oswald', sans-serif;
    font-size: 11px;
    letter-spacing: 0.6px;
    padding: 6px 10px;
    border-radius: 6px;
    transform: rotate(-8deg);
    box-shadow: 0 3px 8px rgba(91, 106, 191, 0.3);
  }
  .hours-title-row h2 {
    font-family: 'Oswald', sans-serif;
    font-size: 24px;
    color: #5b6abf;
    margin: 0;
    letter-spacing: 0.5px;
  }
  .hours-detail {
    display: flex;
    align-items: center;
    gap: 12px;
    font-family: 'Oswald', sans-serif;
    font-size: 18px;
    color: #4b5563;
    margin-bottom: 10px;
  }

  /* Green Buy Ticket Promo Card */
  .ticket-promo-card {
    position: relative;
    background: #7f9d79;
    border-radius: 14px;
    padding: 22px 24px;
    color: #ffffff;
    box-shadow: 0 10px 24px rgba(61, 86, 56, 0.22);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-top: 8px;
  }
  .ticket-stub-badge {
    position: absolute;
    top: -18px;
    left: -14px;
    background: #f59e0b;
    color: #fffbeb;
    width: 68px;
    height: 36px;
    border-radius: 6px;
    transform: rotate(-28deg);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.16);
    border: 2px dashed rgba(255, 255, 255, 0.7);
  }
  .promo-animals {
    font-size: 46px;
    line-height: 1;
    padding-left: 16px;
  }
  .promo-right {
    text-align: right;
  }
  .promo-right h3 {
    font-family: 'Oswald', sans-serif;
    font-size: 24px;
    margin: 0 0 12px;
    letter-spacing: 0.5px;
  }
  .btn-ticket-amber {
    display: inline-block;
    background: #f6b24c;
    color: #2c2214;
    border: 2px solid #3f3322;
    border-radius: 999px;
    padding: 7px 20px;
    font-family: 'Oswald', sans-serif;
    font-size: 15px;
    font-weight: 700;
    text-decoration: none;
    transition: transform 0.15s ease;
  }
  .btn-ticket-amber:hover {
    transform: translateY(-2px);
  }

  /* Right Column: Live Visitor Counter & Chart */
  .visitor-col-head {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-bottom: 14px;
  }
  .visitor-col-head h2 {
    font-family: 'Oswald', sans-serif;
    font-size: 21px;
    margin: 0;
    color: #3d352e;
  }
  .visitor-col-head .live-red {
    color: #e11d48;
  }
  .chart-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 20px 18px 16px;
    box-shadow: 0 8px 24px rgba(24, 39, 14, 0.07);
    border: 1px solid #e6eedb;
  }
  .chart-legend {
    text-align: center;
    font-size: 11px;
    color: #64748b;
    margin-bottom: 12px;
  }
  .chart-legend span {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #e11d48;
    margin-right: 5px;
  }
  .bar-chart-area {
    display: grid;
    grid-template-columns: 28px 1fr;
    gap: 8px;
    align-items: end;
  }
  .y-axis {
    height: 190px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    font-size: 10px;
    color: #94a3b8;
    text-align: right;
    padding-bottom: 24px;
  }
  .bars-wrap {
    height: 190px;
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 7px;
    align-items: end;
    border-bottom: 1px solid #cbd5e1;
    padding-bottom: 4px;
  }
  .bar-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    height: 100%;
    justify-content: flex-end;
  }
  .bar-rect {
    width: 100%;
    max-width: 22px;
    background: #e60000;
    border-radius: 4px 4px 0 0;
    transition: opacity 0.2s ease;
  }
  .bar-rect:hover {
    opacity: 0.8;
  }
  .x-labels {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 4px;
    margin-left: 36px;
    margin-top: 6px;
    text-align: center;
  }
  .x-labels span {
    font-size: 9px;
    color: #475569;
    transform: rotate(-32deg);
    transform-origin: top center;
    white-space: nowrap;
  }
  .chart-axis-caption {
    text-align: center;
    font-size: 10.5px;
    color: #64748b;
    margin-top: 18px;
    font-weight: 600;
  }

  /* Bottom Park Rules Strip */
  .rules-strip {
    margin-top: 38px;
    background: #ffffff;
    border-radius: 16px;
    padding: 22px 26px;
    border: 1.5px solid #dce5ca;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 18px;
  }
  .rule-box strong {
    display: block;
    font-size: 14px;
    color: #2d5a12;
    margin-bottom: 4px;
  }
  .rule-box p {
    margin: 0;
    font-size: 12.5px;
    color: #55634d;
    line-height: 1.5;
  }

  @media (max-width: 960px) {
    .plan-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<?php include 'partials_nav.php'; ?>

<div class="plan-container">
  <h1 class="plan-heading">PLAN YOUR DAY</h1>

  <div class="plan-grid">
    <!-- Left Column: Weather Widget -->
    <div class="weather-card">
      <div class="weather-top">
        <span class="weather-moon">&#127769;</span>
        <span class="weather-temp">26°</span>
        <div class="weather-desc">
          <strong>Mostly clear</strong>
          Feels like 27°
        </div>
      </div>

      <?php foreach ($forecast as $f): ?>
        <div class="forecast-row">
          <div class="f-day"><?= $f['day'] ?><span><?= $f['date'] ?></span></div>
          <div><?= $f['icon'] ?></div>
          <div class="f-rain">&#128167; <?= $f['rain'] ?></div>
          <div class="f-temp"><?= $f['low'] ?></div>
          <div class="f-bar-track"><div class="f-bar-fill" style="width: <?= $f['bar'] ?>;"></div></div>
          <div class="f-temp"><?= $f['high'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Middle Column: Opening Hours + Buy Ticket Banner -->
    <div class="middle-col">
      <div class="hours-card">
        <div class="hours-title-row">
          <span class="open-sign">OPEN</span>
          <h2>OPENING HOURS</h2>
        </div>

        <div class="hours-detail">
          <span>&#128197;</span>
          <span>DAILY</span>
        </div>
        <div class="hours-detail">
          <span>&#128339;</span>
          <span>9.00 A.M. - 6.00 P.M.</span>
        </div>
      </div>

      <div class="ticket-promo-card">
        <div class="ticket-stub-badge">&#127915;</div>
        <div class="promo-animals">&#128004;&#128037;</div>
        <div class="promo-right">
          <h3>BUY TICKET NOW</h3>
          <a href="book_ticket.php" class="btn-ticket-amber">BOOK TICKET</a>
        </div>
      </div>
    </div>

    <!-- Right Column: Live Visitor Counter & Chart -->
    <div>
      <div class="visitor-col-head">
        <span style="font-size:22px; color:#e11d48;">&#128101;</span>
        <h2><span class="live-red">LIVE</span> VISITOR COUNTER: 58</h2>
      </div>

      <div class="chart-card">
        <div class="chart-legend"><span></span>Number of visitors</div>

        <div class="bar-chart-area">
          <div class="y-axis">
            <span>140</span>
            <span>120</span>
            <span>100</span>
            <span>80</span>
            <span>60</span>
            <span>40</span>
            <span>20</span>
            <span>0</span>
          </div>

          <div class="bars-wrap">
            <?php foreach ($visitorStats as $stat): ?>
              <div class="bar-item" title="<?= $stat['day'] ?>: ~<?= $stat['count'] ?> visitors">
                <div class="bar-rect" style="height: <?= $stat['pct'] ?>%;"></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="x-labels">
          <?php foreach ($visitorStats as $stat): ?>
            <span><?= $stat['day'] ?></span>
          <?php endforeach; ?>
        </div>

        <div class="chart-axis-caption">Day</div>
      </div>
    </div>
  </div>

  <!-- Quick Visitor Rules & Tips -->
  <div class="rules-strip">
    <div class="rule-box">
      <strong>&#128247; Flash-Free Photography</strong>
      <p>Keep camera flash off near nocturnal and small animals so they stay calm and comfortable.</p>
    </div>
    <div class="rule-box">
      <strong>&#129365; Zoo-Approved Feed Only</strong>
      <p>Use feed packs provided at our feeding stations to protect animal digestion and health.</p>
    </div>
    <div class="rule-box">
      <strong>&#128694; Kid &amp; Stroller Friendly</strong>
      <p>Paved walkways, shaded rest benches, and washrooms are available throughout the park.</p>
    </div>
  </div>
</div>

</body>
</html>