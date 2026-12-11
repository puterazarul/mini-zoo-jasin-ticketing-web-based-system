<?php
require 'config.php';

$adminLoggedIn = function_exists('is_admin') && is_admin();

if ($adminLoggedIn) {
    $staffHref  = '../admin_user_2/admin_dashboard.php';
    $staffLabel = 'ADMIN';
} else {
    $staffHref  = '../admin_user_2/frmlogin.php';
    $staffLabel = 'STAFF';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Jasin Mini Zoo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<style>
  * {
    box-sizing: border-box;
  }
  html {
    scroll-behavior: smooth;
  }
  body {
    margin: 0;
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: #f5f7ec;
    color: #162210;
    overflow-x: hidden;
    overflow-y: auto !important;
  }

  /* Top-Left Diagonal STAFF / ADMIN Login Ribbon */
  .staff-corner-ribbon {
    position: fixed;
    top: 0;
    left: 0;
    width: 108px;
    height: 108px;
    background: #cbd5e1;
    clip-path: polygon(0 0, 100% 0, 0 100%);
    z-index: 1000;
    text-decoration: none;
    box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.22);
    transition: background 0.2s ease;
  }
  .staff-corner-ribbon:hover {
    background: #b5f324;
  }
  .staff-corner-ribbon span {
    position: absolute;
    top: 24px;
    left: 11px;
    transform: rotate(-45deg);
    font-family: 'Oswald', sans-serif;
    font-size: 16px;
    font-weight: 700;
    letter-spacing: 1px;
    color: #1e293b;
    text-transform: uppercase;
    user-select: none;
  }

  /* Navbar Pill Styling */
  .hero .jmz-nav-wrap {
    padding: 16px 24px 0 92px;
    position: relative;
    z-index: 30;
  }
  .hero .jmz-navbar {
    max-width: 980px;
    margin: 0 auto;
    background: #ffffff;
    border-radius: 999px;
    padding: 7px 12px 7px 22px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.18);
  }
  .hero .jmz-brand img {
    height: 40px;
  }
  .hero .jmz-links {
    gap: 20px;
  }
  .hero .jmz-links a {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    letter-spacing: 0.3px;
    color: #1c2418;
  }
  .hero .jmz-links a.active {
    color: #65a30d;
  }
  .hero .jmz-book-btn {
    background: #b5f324;
    border: 1.5px solid #659900;
    border-radius: 999px;
    padding: 8px 20px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.4px;
    color: #142103;
  }

  /* Hero Section */
  .hero {
    position: relative;
    min-height: 610px;
    background:
      linear-gradient(90deg, rgba(16, 26, 7, 0.72) 0%, rgba(24, 38, 10, 0.42) 45%, rgba(20, 30, 10, 0.05) 75%, rgba(16, 26, 7, 0.30) 100%),
      url('assets/image/hero-banner.jpg') center center / cover no-repeat;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding-bottom: 78px;
    overflow: hidden;
  }

  /* Decorative Corner Foliage & Paw Watermarks */
  .hero-leaves-top {
    position: absolute;
    top: -6px;
    left: -8px;
    width: 245px;
    pointer-events: none;
    z-index: 6;
  }
  .hero-leaves-bottom-left {
    position: absolute;
    bottom: 24px;
    left: -10px;
    width: 195px;
    pointer-events: none;
    z-index: 7;
  }
  .hero-paw-left {
    position: absolute;
    top: 142px;
    left: 48px;
    width: 46px;
    opacity: 0.11;
    transform: rotate(-18deg);
    pointer-events: none;
    z-index: 4;
  }
  .hero-paw-right {
    position: absolute;
    top: 210px;
    right: 68px;
    width: 48px;
    opacity: 0.12;
    transform: rotate(22deg);
    pointer-events: none;
    z-index: 4;
  }

  /* Hero Left Content */
  .hero-content-wrap {
    width: 100%;
    max-width: 1040px;
    margin: auto;
    padding: 46px 32px 34px;
    position: relative;
    z-index: 10;
  }

  .discover-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: linear-gradient(90deg, #8fd41e 0%, #b5f324 100%);
    color: #162604;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.9px;
    padding: 5px 14px;
    border-radius: 999px;
    margin-bottom: 14px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22);
  }
  .discover-pill svg {
    width: 13px;
    height: 13px;
    fill: #1b2e05;
  }

  .hero-main-title {
    font-family: 'Anton', 'Oswald', sans-serif;
    font-size: clamp(50px, 6.2vw, 76px);
    font-weight: 400;
    color: #ffffff;
    line-height: 1.0;
    letter-spacing: 1.5px;
    margin: 0 0 14px;
    text-align: left;
    text-shadow: 0 4px 20px rgba(0, 0, 0, 0.36);
  }

  .hero-subtitle {
    max-width: 455px;
    font-size: 15.5px;
    line-height: 1.58;
    color: #e6eedc;
    margin: 0 0 28px;
    text-align: left;
    font-weight: 400;
  }
  .hero-subtitle strong {
    color: #ffffff;
    font-weight: 700;
  }

  .hero-cta-row {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
  }

  .btn-hero-lime {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    background: #b5f324;
    color: #111c03;
    border: none;
    border-radius: 999px;
    padding: 13px 26px;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 0.5px;
    text-decoration: none;
    box-shadow: 0 8px 20px rgba(181, 243, 36, 0.30);
    transition: transform 0.15s ease, background 0.15s ease;
  }
  .btn-hero-lime:hover {
    background: #c5ff3b;
    transform: translateY(-2px);
  }
  .btn-hero-lime svg {
    width: 16px;
    height: 16px;
  }

  .btn-hero-outline {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(18, 28, 10, 0.72);
    color: #ffffff;
    border: 1.5px solid rgba(255, 255, 255, 0.58);
    border-radius: 999px;
    padding: 12px 24px;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-decoration: none;
    backdrop-filter: blur(4px);
    transition: background 0.15s ease, border-color 0.15s ease;
  }
  .btn-hero-outline:hover {
    background: rgba(255, 255, 255, 0.16);
    border-color: #ffffff;
  }

  /* Right Side Vertical Scroll Tracker */
  .right-scroll-rail {
    position: absolute;
    right: 22px;
    top: 50%;
    transform: translateY(-42%);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 7px;
    text-decoration: none;
    color: #ffffff;
    z-index: 15;
  }
  .rail-line-top {
    width: 1.5px;
    height: 34px;
    background: rgba(255, 255, 255, 0.45);
  }
  .rail-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #b5f324;
    box-shadow: 0 0 0 3px rgba(181, 243, 36, 0.25);
  }
  .rail-line-bottom {
    width: 1.5px;
    height: 44px;
    background: rgba(255, 255, 255, 0.45);
  }
  .rail-label {
    font-size: 10px;
    font-weight: 600;
    line-height: 1.25;
    text-align: center;
    opacity: 0.92;
  }
  .rail-chevron {
    font-size: 12px;
    line-height: 1;
    opacity: 0.9;
  }

  /* Cream Wave & Center Round Button */
  .hero-wave-bottom {
    position: absolute;
    bottom: -1px;
    left: 0;
    width: 100%;
    line-height: 0;
    z-index: 8;
    pointer-events: none;
  }
  .hero-wave-bottom svg {
    width: 100%;
    height: 68px;
    display: block;
  }
  .wave-circle-trigger {
    position: absolute;
    bottom: 24px;
    left: 50%;
    transform: translateX(-50%);
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #9eb35f;
    border: 2px solid #ffffff;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    z-index: 16;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
    transition: transform 0.2s ease, background 0.2s ease;
  }
  .wave-circle-trigger:hover {
    background: #849a43;
    transform: translate(-50%, 3px);
  }

  /* Explore Features Section */
  .explore-section {
    position: relative;
    background: #f5f7ec;
    padding: 18px 24px 92px;
    overflow: hidden;
  }
  .explore-paw-left {
    position: absolute;
    top: 42px;
    left: 52px;
    width: 44px;
    opacity: 0.14;
    transform: rotate(-16deg);
    pointer-events: none;
  }
  .explore-paw-right {
    position: absolute;
    top: 26px;
    right: 54px;
    width: 46px;
    opacity: 0.14;
    transform: rotate(22deg);
    pointer-events: none;
  }
  .explore-leaves-right {
    position: absolute;
    bottom: 18px;
    right: -12px;
    width: 155px;
    pointer-events: none;
    z-index: 3;
  }

  .explore-inner {
    max-width: 1060px;
    margin: 0 auto;
    position: relative;
    z-index: 5;
  }
  .explore-header {
    text-align: center;
    margin-bottom: 34px;
  }
  .tag-our-features {
    display: inline-block;
    background: #edf1e1;
    border: 1px solid #d7dfc4;
    color: #364f1d;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.9px;
    padding: 4px 14px;
    border-radius: 999px;
    margin-bottom: 10px;
  }
  .explore-title-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
    margin-bottom: 8px;
  }
  .explore-title-row h2 {
    font-size: clamp(26px, 3.6vw, 35px);
    font-weight: 800;
    color: #162210;
    margin: 0;
    letter-spacing: -0.3px;
  }
  .explore-title-row h2 .green-underlined {
    color: #5b8c22;
    display: inline-block;
    border-bottom: 3.5px solid #96dc28;
    padding-bottom: 2px;
    line-height: 1.05;
  }
  .title-rays {
    width: 26px;
    height: 28px;
    flex-shrink: 0;
  }
  .explore-tagline {
    font-size: 13.5px;
    color: #55634d;
    margin: 0;
    font-weight: 500;
  }

  /* 4 Feature Cards */
  .feature-cards-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
  }
  .zoo-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 9px 9px 16px;
    box-shadow: 0 8px 22px rgba(24, 39, 14, 0.08);
    border: 1px solid #e7ecdc;
    display: flex;
    flex-direction: column;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .zoo-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 26px rgba(24, 39, 14, 0.13);
  }
  .zoo-card-thumb {
    position: relative;
    height: 134px;
    border-radius: 11px;
    margin-bottom: 18px;
  }
  .zoo-card-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 11px;
    display: block;
  }
  .zoo-card-badge {
    position: absolute;
    bottom: -13px;
    left: 11px;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #4e8121;
    border: 2.5px solid #ffffff;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.18);
  }
  .zoo-card-badge svg {
    width: 14px;
    height: 14px;
    fill: #ffffff;
  }
  .zoo-card-content {
    padding: 0 8px;
    flex: 1;
    display: flex;
    flex-direction: column;
  }
  .zoo-card-content h3 {
    font-size: 14.5px;
    font-weight: 800;
    color: #162210;
    margin: 0 0 6px;
  }
  .zoo-card-content p {
    font-size: 12.2px;
    line-height: 1.48;
    color: #5c6a54;
    margin: 0 0 12px;
    flex: 1;
  }
  .zoo-card-link {
    font-size: 12px;
    font-weight: 800;
    color: #3d6d15;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    align-self: flex-start;
  }
  .zoo-card-link span {
    border-bottom: 1.5px solid #74b72e;
    padding-bottom: 1px;
  }
  .zoo-card-link:hover span {
    color: #264809;
    border-bottom-color: #264809;
  }

  /* Smooth Curved Transition Into Admission Rates */
  .grass-divider {
    position: absolute;
    bottom: -1px;
    left: 0;
    width: 100%;
    line-height: 0;
    z-index: 4;
    pointer-events: none;
  }
  .grass-divider svg {
    width: 100%;
    height: 52px;
    display: block;
  }

  /* Dark Forest Admission Rates Section */
  .admission-section {
    background: #253e12;
    color: #ffffff;
    padding: 18px 24px 52px;
    text-align: center;
  }
  .admission-inner {
    max-width: 820px;
    margin: 0 auto;
  }
  .tag-ticket-pricing {
    display: inline-block;
    background: rgba(181, 243, 36, 0.12);
    border: 1px solid #65a30d;
    color: #b5f324;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.9px;
    padding: 5px 15px;
    border-radius: 999px;
    margin-bottom: 10px;
  }
  .admission-title {
    font-size: clamp(28px, 3.8vw, 36px);
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 30px;
  }
  .rates-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 28px;
  }
  .rate-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 24px 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    box-shadow: 0 10px 26px rgba(0, 0, 0, 0.18);
  }
  .rate-card h3 {
    font-size: 17px;
    font-weight: 800;
    margin: 0;
    color: #162210;
  }
  .rate-tag-price {
    font-size: 18px;
    font-weight: 800;
    color: #162210;
    white-space: nowrap;
  }
  .btn-book-rates {
    display: inline-block;
    background: #b5f324;
    color: #111c03;
    border-radius: 999px;
    padding: 11px 26px;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.5px;
    text-decoration: none;
    box-shadow: 0 6px 18px rgba(181, 243, 36, 0.28);
    transition: transform 0.15s ease, background 0.15s ease;
  }
  .btn-book-rates:hover {
    background: #c5ff3b;
    transform: translateY(-2px);
  }

  /* Newsletter & Promo Subscription Bar */
  .newsletter-band {
    background: #354728;
    border-top: 1px solid rgba(255, 255, 255, 0.12);
    border-bottom: 1px solid rgba(255, 255, 255, 0.12);
    padding: 24px 24px;
    color: #ffffff;
  }
  .newsletter-inner {
    max-width: 1060px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
  }
  .newsletter-text h3 {
    margin: 0 0 3px;
    font-size: 17px;
    font-weight: 800;
    color: #ffffff;
  }
  .newsletter-text p {
    margin: 0;
    font-size: 12.5px;
    color: #d5e2ca;
  }
  .newsletter-form {
    display: flex;
    align-items: stretch;
    max-width: 400px;
    width: 100%;
  }
  .newsletter-form input {
    flex: 1;
    border: none;
    border-radius: 8px 0 0 8px;
    padding: 11px 14px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13.5px;
    color: #162210;
    outline: none;
  }
  .newsletter-form button {
    background: #b5f324;
    color: #111c03;
    border: none;
    border-radius: 0 8px 8px 0;
    padding: 0 22px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    transition: background 0.15s ease;
  }
  .newsletter-form button:hover {
    background: #c5ff3b;
  }
  .newsletter-msg {
    width: 100%;
    font-size: 12.5px;
    font-weight: 700;
    color: #b5f324;
    margin-top: 6px;
    display: none;
  }

  /* Rich Multi-Column Zoo Footer */
  .zoo-main-footer {
    background: #14220a;
    color: #e2ebd9;
    padding: 48px 24px 28px;
  }
  .footer-grid {
    max-width: 1060px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1.35fr 1fr 1fr 1.1fr;
    gap: 34px;
  }
  .footer-brand-col img {
    height: 54px;
    width: auto;
    margin-bottom: 12px;
    display: block;
  }
  .footer-brand-col p {
    font-size: 12.8px;
    line-height: 1.65;
    color: #b7c7ab;
    margin: 0 0 14px;
  }
  .footer-badge-melaka {
    display: inline-block;
    background: rgba(181, 243, 36, 0.12);
    border: 1px solid rgba(181, 243, 36, 0.35);
    color: #b5f324;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 999px;
  }

  .footer-col h4 {
    font-size: 14.5px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 14px;
    letter-spacing: 0.3px;
  }
  .footer-links-list {
    list-style: none;
    padding: 0;
    margin: 0;
  }
  .footer-links-list li {
    margin-bottom: 9px;
  }
  .footer-links-list a {
    color: #c2d1b6;
    text-decoration: none;
    font-size: 13px;
    transition: color 0.15s ease;
  }
  .footer-links-list a:hover {
    color: #b5f324;
  }

  .footer-hours-text {
    font-size: 12.8px;
    line-height: 1.65;
    color: #c2d1b6;
    margin: 0 0 18px;
  }
  .footer-hours-text strong {
    color: #ffffff;
  }
  .find-us-row {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .map-app-btn {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
    transition: transform 0.15s ease;
  }
  .map-app-btn:hover {
    transform: translateY(-3px);
  }
  .map-app-btn.waze {
    background: #33ccff;
  }

  .footer-bottom-bar {
    max-width: 1060px;
    margin: 34px auto 0;
    padding-top: 18px;
    border-top: 1px solid rgba(255, 255, 255, 0.12);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    font-size: 12px;
    color: #96a889;
  }
  .footer-bottom-bar a {
    color: #b5f324;
    text-decoration: none;
    font-weight: 700;
  }

  @media (max-width: 960px) {
    .feature-cards-grid {
      grid-template-columns: repeat(2, 1fr);
    }
    .footer-grid {
      grid-template-columns: repeat(2, 1fr);
    }
  }
  @media (max-width: 640px) {
    .hero .jmz-nav-wrap {
      padding: 64px 16px 0;
    }
    .feature-cards-grid,
    .rates-grid,
    .footer-grid {
      grid-template-columns: 1fr;
    }
    .right-scroll-rail,
    .hero-leaves-top {
      display: none;
    }
  }
</style>
</head>
<body>

<!-- Top-Left STAFF / ADMIN Login Ribbon -->
<a class="staff-corner-ribbon" href="<?= htmlspecialchars($staffHref) ?>" title="Staff / Admin Login">
  <span><?= htmlspecialchars($staffLabel) ?></span>
</a>

<section class="hero">
  <?php include 'partials_nav.php'; ?>

  <!-- Top-Left Tropical Leaves Frame -->
  <svg class="hero-leaves-top" viewBox="0 0 260 220" fill="none">
    <path d="M0 0 H155 C135 32 95 45 55 38 C78 65 72 105 40 128 C26 105 15 95 0 92 Z" fill="#182b08"/>
    <path d="M0 0 H110 C98 28 70 42 38 40 C58 68 50 112 18 140 C10 122 4 110 0 105 Z" fill="#3a5e14" opacity="0.9"/>
    <path d="M72 4 C105 14 132 8 152 -2 C136 22 106 32 76 24 Z" fill="#639622"/>
    <path d="M18 52 C38 82 36 122 12 152 C6 125 6 88 18 52 Z" fill="#4f7c1b"/>
  </svg>

  <!-- Bottom-Left Grass & Leaf Accent -->
  <svg class="hero-leaves-bottom-left" viewBox="0 0 220 130" fill="none">
    <path d="M0 130 V48 C18 68 28 96 30 125 C34 86 50 56 72 40 C66 74 68 102 76 126 C88 94 108 74 134 66 C118 92 114 112 118 130 Z" fill="#2d4c10"/>
    <path d="M0 130 V74 C22 86 38 106 46 130 C56 98 76 76 102 68 C90 92 88 112 94 130 Z" fill="#487519"/>
  </svg>

  <!-- Subtle Hero Paw Watermarks -->
  <svg class="hero-paw-left" viewBox="0 0 64 64">
    <ellipse cx="16" cy="22" rx="5.5" ry="8" fill="#ffffff"/>
    <ellipse cx="27" cy="14" rx="5.5" ry="8" fill="#ffffff"/>
    <ellipse cx="39" cy="15" rx="5.5" ry="8" fill="#ffffff"/>
    <ellipse cx="49" cy="24" rx="5.5" ry="8" fill="#ffffff"/>
    <path d="M18 42 C18 32 46 32 46 42 C46 50 38 53 32 53 C26 53 18 50 18 42 Z" fill="#ffffff"/>
  </svg>
  <svg class="hero-paw-right" viewBox="0 0 64 64">
    <ellipse cx="16" cy="22" rx="5.5" ry="8" fill="#ffffff"/>
    <ellipse cx="27" cy="14" rx="5.5" ry="8" fill="#ffffff"/>
    <ellipse cx="39" cy="15" rx="5.5" ry="8" fill="#ffffff"/>
    <ellipse cx="49" cy="24" rx="5.5" ry="8" fill="#ffffff"/>
    <path d="M18 42 C18 32 46 32 46 42 C46 50 38 53 32 53 C26 53 18 50 18 42 Z" fill="#ffffff"/>
  </svg>

  <!-- Main Left-Aligned Hero Copy -->
  <div class="hero-content-wrap">
    <div class="discover-pill">
      <svg viewBox="0 0 64 64">
        <ellipse cx="16" cy="22" rx="5.5" ry="8"/>
        <ellipse cx="27" cy="14" rx="5.5" ry="8"/>
        <ellipse cx="39" cy="15" rx="5.5" ry="8"/>
        <ellipse cx="49" cy="24" rx="5.5" ry="8"/>
        <path d="M18 42 C18 32 46 32 46 42 C46 50 38 53 32 53 C26 53 18 50 18 42 Z"/>
      </svg>
      <span>DISCOVER WILDLIFE</span>
    </div>

    <h1 class="hero-main-title">JASIN MINI ZOO</h1>

    <p class="hero-subtitle">
      Get up close with friendly animals, interactive feeding zones, and family-friendly exhibits right in <strong>Jasin, Melaka.</strong>
    </p>

    <div class="hero-cta-row">
      <a href="book_ticket.php" class="btn-hero-lime">
        <svg viewBox="0 0 24 24" fill="none" stroke="#111c03" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/>
          <path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/>
        </svg>
        <span>BUY TICKET</span>
      </a>

      <a href="#explore" class="btn-hero-outline">
        <span>EXPLORE MORE</span>
        <span>&darr;</span>
      </a>
    </div>
  </div>

  <!-- Right Side Vertical Scroll Rail -->
  <a href="#explore" class="right-scroll-rail" aria-label="Scroll down">
    <span class="rail-line-top"></span>
    <span class="rail-dot"></span>
    <span class="rail-line-bottom"></span>
    <span class="rail-label">Scroll<br>Down</span>
    <span class="rail-chevron">&#8964;</span>
  </a>

  <!-- Center Down Circle on Wave -->
  <a href="#explore" class="wave-circle-trigger" aria-label="Scroll to features">&#8964;</a>

  <!-- Smooth Cream Wave Divider -->
  <div class="hero-wave-bottom">
    <svg viewBox="0 0 1440 85" preserveAspectRatio="none">
      <path fill="#f5f7ec" d="M0,18 C230,72 470,12 720,46 C970,80 1210,16 1440,34 L1440,85 L0,85 Z"></path>
    </svg>
  </div>
</section>

<!-- OUR FEATURES / EXPLORE SECTION -->
<section class="explore-section" id="explore">
  <!-- Background Paw Watermarks -->
  <svg class="explore-paw-left" viewBox="0 0 64 64">
    <ellipse cx="16" cy="22" rx="5.5" ry="8" fill="#6b8447"/>
    <ellipse cx="27" cy="14" rx="5.5" ry="8" fill="#6b8447"/>
    <ellipse cx="39" cy="15" rx="5.5" ry="8" fill="#6b8447"/>
    <ellipse cx="49" cy="24" rx="5.5" ry="8" fill="#6b8447"/>
    <path d="M18 42 C18 32 46 32 46 42 C46 50 38 53 32 53 C26 53 18 50 18 42 Z" fill="#6b8447"/>
  </svg>
  <svg class="explore-paw-right" viewBox="0 0 64 64">
    <ellipse cx="16" cy="22" rx="5.5" ry="8" fill="#6b8447"/>
    <ellipse cx="27" cy="14" rx="5.5" ry="8" fill="#6b8447"/>
    <ellipse cx="39" cy="15" rx="5.5" ry="8" fill="#6b8447"/>
    <ellipse cx="49" cy="24" rx="5.5" ry="8" fill="#6b8447"/>
    <path d="M18 42 C18 32 46 32 46 42 C46 50 38 53 32 53 C26 53 18 50 18 42 Z" fill="#6b8447"/>
  </svg>

  <!-- Bottom-Right Dark Tropical Leaves -->
  <svg class="explore-leaves-right" viewBox="0 0 180 180" fill="none">
    <path d="M180 40 C138 52 108 82 94 120 C128 106 156 96 180 96 Z" fill="#2b4911"/>
    <path d="M180 86 C132 88 94 110 74 146 C112 136 146 132 180 136 Z" fill="#3b6119"/>
    <path d="M180 124 C140 124 108 140 90 172 C124 166 154 166 180 172 Z" fill="#1e350b"/>
  </svg>

  <div class="explore-inner">
    <div class="explore-header">
      <div class="tag-our-features">OUR FEATURES</div>

      <div class="explore-title-row">
        <!-- Left Decorative Green Rays -->
        <svg class="title-rays" viewBox="0 0 32 32" fill="none">
          <path d="M26 11 L13 5" stroke="#6aa121" stroke-width="3" stroke-linecap="round"/>
          <path d="M25 18 L9 17" stroke="#6aa121" stroke-width="3" stroke-linecap="round"/>
          <path d="M26 24 L15 28" stroke="#6aa121" stroke-width="3" stroke-linecap="round"/>
        </svg>

        <h2>Explore Jasin <span class="green-underlined">Mini Zoo</span></h2>

        <!-- Right Decorative Green Rays -->
        <svg class="title-rays" viewBox="0 0 32 32" fill="none">
          <path d="M6 11 L19 5" stroke="#6aa121" stroke-width="3" stroke-linecap="round"/>
          <path d="M7 18 L23 17" stroke="#6aa121" stroke-width="3" stroke-linecap="round"/>
          <path d="M6 24 L17 28" stroke="#6aa121" stroke-width="3" stroke-linecap="round"/>
        </svg>
      </div>

      <p class="explore-tagline">Fun for all ages, educational for all minds.</p>
    </div>

    <div class="feature-cards-grid">
      <!-- Card 1: Capybara & Petting Zone -->
      <div class="zoo-card">
        <div class="zoo-card-thumb">
          <img src="assets/image/zoo-bg.jpg" alt="Capybara &amp; Petting Zone">
          <div class="zoo-card-badge">
            <svg viewBox="0 0 64 64">
              <ellipse cx="16" cy="22" rx="5.5" ry="8"/>
              <ellipse cx="27" cy="14" rx="5.5" ry="8"/>
              <ellipse cx="39" cy="15" rx="5.5" ry="8"/>
              <ellipse cx="49" cy="24" rx="5.5" ry="8"/>
              <path d="M18 42 C18 32 46 32 46 42 C46 50 38 53 32 53 C26 53 18 50 18 42 Z"/>
            </svg>
          </div>
        </div>
        <div class="zoo-card-content">
          <h3>Capybara &amp; Petting Zone</h3>
          <p>Meet our gentle capybaras, raccoons, and alpacas.</p>
          <a href="exhibit.php" class="zoo-card-link"><span>View Exhibits</span> &rarr;</a>
        </div>
      </div>

      <!-- Card 2: Daily Feeding Activities -->
      <div class="zoo-card">
        <div class="zoo-card-thumb">
          <img src="https://images.unsplash.com/photo-1583337130417-3346a1be7dee?auto=format&fit=crop&w=600&q=80"
               onerror="this.src='assets/image/zoo-bg.jpg'" alt="Daily Feeding Activities">
          <div class="zoo-card-badge">
            <svg viewBox="0 0 24 24">
              <path d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V10h14v10zm0-12H5V6h14v2z"/>
            </svg>
          </div>
        </div>
        <div class="zoo-card-content">
          <h3>Daily Feeding Activities</h3>
          <p>Join scheduled feeding sessions.</p>
          <a href="activities.php" class="zoo-card-link"><span>See Activities</span> &rarr;</a>
        </div>
      </div>

      <!-- Card 3: Plan Your Visit -->
      <div class="zoo-card">
        <div class="zoo-card-thumb">
          <img src="https://images.unsplash.com/photo-1552728089-57bdde30beb3?auto=format&fit=crop&w=600&q=80"
               onerror="this.src='assets/image/zoo-bg.jpg'" alt="Plan Your Visit">
          <div class="zoo-card-badge">
            <svg viewBox="0 0 24 24">
              <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z"/>
            </svg>
          </div>
        </div>
        <div class="zoo-card-content">
          <h3>Plan Your Visit</h3>
          <p>Check park rules and map routes.</p>
          <a href="visitor_guide.php" class="zoo-card-link"><span>Visitor Guide</span> &rarr;</a>
        </div>
      </div>

      <!-- Card 4: Family-Friendly Fun -->
      <div class="zoo-card">
        <div class="zoo-card-thumb">
          <img src="https://images.unsplash.com/photo-1586959140255-aab0163e21cf?auto=format&fit=crop&w=600&q=80"
               onerror="this.src='assets/image/zoo-bg.jpg'" alt="Family-Friendly Fun">
          <div class="zoo-card-badge">
            <svg viewBox="0 0 24 24">
              <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
            </svg>
          </div>
        </div>
        <div class="zoo-card-content">
          <h3>Family-Friendly Fun</h3>
          <p>A fun and educational experience for the whole family.</p>
          <a href="about.php" class="zoo-card-link"><span>About Us</span> &rarr;</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Smooth Curved Edge Into Admission Rates -->
  <div class="grass-divider">
    <svg viewBox="0 0 1440 55" preserveAspectRatio="none">
      <path fill="#253e12" d="M0,45 Q720,-10 1440,45 L1440,55 L0,55 Z"></path>
    </svg>
  </div>
</section>

<!-- TICKET PRICING / ADMISSION RATES SECTION -->
<section class="admission-section">
  <div class="admission-inner">
    <div class="tag-ticket-pricing">TICKET PRICING</div>
    <h2 class="admission-title">Admission Rates</h2>

    <div class="rates-grid">
      <div class="rate-card">
        <h3>Malaysian</h3>
        <div class="rate-tag-price">RM 25.00</div>
      </div>

      <div class="rate-card">
        <h3>Non-Malaysian</h3>
        <div class="rate-tag-price">RM 20.00</div>
      </div>
    </div>

    <a href="book_ticket.php" class="btn-book-rates">BOOK YOUR TICKET NOW</a>
  </div>
</section>

<!-- NEWSLETTER / EXCLUSIVE OFFERS BAR -->
<section class="newsletter-band">
  <div class="newsletter-inner">
    <div class="newsletter-text">
      <h3>Subscribe for latest updates and exclusive offers!</h3>
      <p>Get notified about school holiday feeding schedules and new member promo codes.</p>
    </div>

    <form class="newsletter-form" onsubmit="subscribeUpdates(event)">
      <input type="email" id="subEmail" placeholder="Email Address" required>
      <button type="submit">Submit</button>
    </form>
    <div class="newsletter-msg" id="subMsg">&#10003; Thank you! You are subscribed to Jasin Mini Zoo updates.</div>
  </div>
</section>

<!-- MULTI-COLUMN VISITOR INFORMATION & DIRECTORY FOOTER -->
<footer class="zoo-main-footer">
  <div class="footer-grid">
    <!-- Column 1: Zoo Brand & Story -->
    <div class="footer-brand-col">
      <img src="assets/image/logo.png.png" alt="Jasin Mini Zoo">
      <p>
        Opened in October 2025, Jasin Mini Zoo is an interactive family destination in Jasin, Melaka offering hands-on animal petting, bottle-feeding, and wildlife education for all ages.
      </p>
      <span class="footer-badge-melaka">&#128205; Jasin, Melaka, Malaysia</span>
    </div>

    <!-- Column 2: Visitor Information -->
    <div class="footer-col">
      <h4>Visitor Information</h4>
      <ul class="footer-links-list">
        <li><a href="visitor_guide.php">Opening Hours &amp; Guide</a></li>
        <li><a href="exhibit.php">Animal Exhibits</a></li>
        <li><a href="activities.php">Daily Feeding Activities</a></li>
        <li><a href="book_ticket.php">Buy Online Tickets</a></li>
        <li><a href="purchased_tickets.php">Retrieve Purchased Tickets</a></li>
      </ul>
    </div>

    <!-- Column 3: Our Zoo & Policies -->
    <div class="footer-col">
      <h4>Our Zoo &amp; Policies</h4>
      <ul class="footer-links-list">
        <li><a href="about.php">About Jasin Mini Zoo</a></li>
        <li><a href="visitor_guide.php">Park Rules &amp; Safety</a></li>
        <li><a href="register.php">Member Registration (40% Off)</a></li>
        <li><a href="visitor_guide.php">Privacy &amp; PDPA Policy</a></li>
        <li><a href="<?= htmlspecialchars($staffHref) ?>">Staff / Admin Portal</a></li>
      </ul>
    </div>

    <!-- Column 4: Opening Hours & Find Us -->
    <div class="footer-col">
      <h4>Opening Hours</h4>
      <p class="footer-hours-text">
        <strong>Monday to Sunday:</strong> 9:00 AM – 6:00 PM<br>
        <strong>Last Admission:</strong> 5:15 PM<br>
        Open on Weekends &amp; Public Holidays
      </p>

      <h4>Find Us</h4>
      <div class="find-us-row">
        <!-- Google Maps Button -->
        <a class="map-app-btn" href="https://www.google.com/maps/search/?api=1&query=Jasin+Mini+Zoo+Melaka" target="_blank" rel="noopener" title="Open in Google Maps">
          <svg width="24" height="24" viewBox="0 0 24 24">
            <path fill="#EA4335" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/>
            <circle fill="#FFFFFF" cx="12" cy="9" r="2.6"/>
          </svg>
        </a>

        <!-- Waze Button -->
        <a class="map-app-btn waze" href="https://waze.com/ul?q=Jasin%20Mini%20Zoo%20Melaka" target="_blank" rel="noopener" title="Navigate with Waze">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
            <path d="M12 4C7.8 4 4.5 7 4.5 10.8c0 1.8.8 3.4 2 4.6-.2.9-.7 1.7-1.4 2.2 1.4.2 2.9-.2 3.9-1 1 .3 2 .4 3 .4 4.2 0 7.5-3 7.5-6.2C19.5 7 16.2 4 12 4z" fill="#FFFFFF" stroke="#1E293B" stroke-width="1.6"/>
            <circle cx="9.8" cy="10.2" r="1.1" fill="#1E293B"/>
            <circle cx="14.2" cy="10.2" r="1.1" fill="#1E293B"/>
            <path d="M9.6 12.8c.7.9 1.5 1.3 2.4 1.3.9 0 1.7-.4 2.4-1.3" stroke="#1E293B" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
        </a>
      </div>
    </div>
  </div>

  <div class="footer-bottom-bar">
    <span>&copy; <?= date('Y') ?> Jasin Mini Zoo, Melaka. All rights reserved.</span>
    <span><a href="<?= htmlspecialchars($staffHref) ?>">Staff / Admin Login</a></span>
  </div>
</footer>

<script>
function subscribeUpdates(e) {
  e.preventDefault();
  const input = document.getElementById('subEmail');
  const msg   = document.getElementById('subMsg');
  if (input && input.value.trim() !== '') {
    msg.style.display = 'block';
    input.value = '';
  }
}
</script>

</body>
</html>