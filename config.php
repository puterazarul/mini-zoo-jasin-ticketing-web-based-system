<?php
// config.php - database connection + helpers (include at the top of every page)
date_default_timezone_set('Asia/Kuala_Lumpur');
session_start();

$DB_HOST = 'localhost';
$DB_USER = 'root';      // XAMPP default
$DB_PASS = '';          // XAMPP default is empty
$DB_NAME = 'jasin_mini_zoo';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Database connection failed. Check config.php and that MySQL is running in XAMPP.');
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check() {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
function is_logged_in() { return !empty($_SESSION['user_id']); }
function is_admin()     { return ($_SESSION['role'] ?? '') === 'admin'; }
function require_login() {
    if (!is_logged_in()) { header('Location: login.php'); exit; }
}