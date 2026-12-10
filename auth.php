<?php
require_once 'db.php';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['CUS_ID'], $_SESSION['CUS_NAME']);
    header('Location: book_date.php');
    exit;
}

$message = '';
$tab = $_GET['tab'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['cus_email'] ?? '');
    $password = $_POST['cus_pass'] ?? '';

    if (isset($_POST['register'])) {
        $cusId       = generateNextId($conn, 'CUSTOMER', 'CUS_ID', 'CUS', 3, 1);
        $name        = trim($_POST['cus_name'] ?? '');
        $nationality = trim($_POST['cus_nationality'] ?? 'Malaysian');
        $gender      = trim($_POST['cus_gender'] ?? '');
        $dob         = $_POST['cus_dob'] ?: null;
        $icNum       = trim($_POST['cus_ic_num'] ?? '');
        $phoneNum    = trim($_POST['cus_phone_num'] ?? '');
        $hash        = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            'INSERT INTO CUSTOMER (CUS_ID, CUS_NAME, CUS_NATIONALITY, CUS_GENDER, CUS_DOB, CUS_IC_NUM, CUS_PHONE_NUM, CUS_EMAIL, CUS_PASS)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('sssssssss', $cusId, $name, $nationality, $gender, $dob, $icNum, $phoneNum, $email, $hash);

        if ($stmt->execute()) {
            $_SESSION['CUS_ID']   = $cusId;
            $_SESSION['CUS_NAME'] = $name;
            $message = 'Account created! Use promo code FIRST40 at Cart for 40% OFF.';
        } else {
            $message = 'Registration failed: Email may already exist.';
        }
    } elseif (isset($_POST['login'])) {
        $stmt = $conn->prepare('SELECT CUS_ID, CUS_NAME, CUS_PASS FROM CUSTOMER WHERE CUS_EMAIL = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();

        if ($userRow && password_verify($password, $userRow['CUS_PASS'])) {
            $_SESSION['CUS_ID']   = $userRow['CUS_ID'];
            $_SESSION['CUS_NAME'] = $userRow['CUS_NAME'];
            header('Location: tickets.php');
            exit;
        } else {
            $message = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Account - Jasin Mini Zoo</title>
    <style>
        .auth-card {
            background: #fff; border: 1.5px solid #5a827a; border-radius: 10px;
            max-width: 440px; margin: 30px auto; padding: 26px;
        }
        .auth-card label { font-size: 13px; font-weight: 700; color: #333; }
        .auth-card input, .auth-card select {
            width: 100%; padding: 9px; margin: 5px 0 12px; border: 1px solid #999; border-radius: 6px;
        }
    </style>
</head>
<body>
<?php renderTopBar(); ?>
<div class="container">
    <div class="auth-card">
        <h2 class="page-title" style="font-size:28px;"><?= $tab === 'register' ? 'CREATE ACCOUNT' : 'CUSTOMER SIGN-IN' ?></h2>

        <?php if ($message): ?>
            <p style="background:#eaf8dc; padding:10px; border-radius:6px; margin-bottom:14px; font-size:14px; text-align:center;">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <?php if ($tab === 'register'): ?>
            <form method="POST">
                <label>Full Name</label>
                <input type="text" name="cus_name" required>
                <label>Nationality</label>
                <select name="cus_nationality">
                    <option value="Malaysian">Malaysian</option>
                    <option value="Non-Malaysian">Non-Malaysian</option>
                </select>
                <label>Gender</label>
                <select name="cus_gender">
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
                <label>Date of Birth</label>
                <input type="date" name="cus_dob">
                <label>IC / Passport Number</label>
                <input type="text" name="cus_ic_num" placeholder="e.g. 010203-04-5678">
                <label>Phone Number</label>
                <input type="text" name="cus_phone_num" placeholder="e.g. 012-3456789">
                <label>Email</label>
                <input type="email" name="cus_email" required>
                <label>Password</label>
                <input type="password" name="cus_pass" required>
                <button type="submit" name="register" class="pill-btn btn-brown" style="width:100%; border-radius:6px;">Create Account</button>
            </form>
            <p style="text-align:center; margin-top:14px; font-size:13px;">Already have an account? <a href="auth.php?tab=login">Sign-in</a></p>
        <?php else: ?>
            <form method="POST">
                <label>Email</label>
                <input type="email" name="cus_email" required>
                <label>Password</label>
                <input type="password" name="cus_pass" required>
                <button type="submit" name="login" class="pill-btn btn-teal" style="width:100%; border-radius:6px;">Sign-In</button>
            </form>
            <p style="text-align:center; margin-top:14px; font-size:13px;">First time? <a href="auth.php?tab=register">Create an account for 40% OFF</a></p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>