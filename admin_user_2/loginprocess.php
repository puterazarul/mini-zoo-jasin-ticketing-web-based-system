<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'functions.php';
date_default_timezone_set('Asia/Kuala_Lumpur');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: frmlogin.php');
    exit;
}

$userid   = trim((string)($_POST['fuserid'] ?? ''));
$password = (string)($_POST['fpassword'] ?? '');

if ($userid === '' || $password === '') {
    header('Location: frmlogin.php?err=1');
    exit;
}

$conn = staffDB();
$stmt = mysqli_prepare(
    $conn,
    'SELECT STF_ID, STF_NAME, STF_ROLE, STF_PASS FROM staff WHERE STF_ID = ? LIMIT 1'
);

if (!$stmt) {
    header('Location: frmlogin.php?err=1');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $userid);
mysqli_stmt_execute($stmt);
$res  = mysqli_stmt_get_result($stmt);
$user = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);

$validPassword = false;
if ($user) {
    $stored = (string)($user['STF_PASS'] ?? '');
    if (
        (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$argon2'))
            ? password_verify($password, $stored)
            : hash_equals($stored, $password)
    ) {
        $validPassword = true;
    }
}

if (!$user || !$validPassword) {
    header('Location: frmlogin.php?err=1');
    exit;
}

session_regenerate_id(true);
$_SESSION['STF_ID']   = (string)$user['STF_ID'];
$_SESSION['STF_NAME'] = (string)$user['STF_NAME'];
$_SESSION['STF_ROLE'] = (string)$user['STF_ROLE'];

$key = roleKey($user['STF_ROLE']);
if ($key === 'staff') {
    header('Location: frmstaff.php');
} elseif ($key === 'cashier') {
    header('Location: sellticket.php');
} elseif ($key === 'gatekeeper') {
    header('Location: scanticket.php');
} else {
    header('Location: admin_dashboard.php');
}
exit;