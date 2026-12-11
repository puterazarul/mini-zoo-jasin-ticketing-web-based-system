<?php
    include 'functions.php'; requireAdmin(); $dbc = connectDB();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfVerify()) { done(false, '', 'liststaff.php'); }

    $id    = (int)($_POST['fold'] ?? 0);
    $name  = trim((string)($_POST['fname'] ?? ''));
    $role  = trim((string)($_POST['frole'] ?? ''));
    $phone = trim((string)($_POST['fphone'] ?? ''));
    $email = trim((string)($_POST['femail'] ?? ''));
    $raw   = (string)($_POST['fpassword'] ?? '');

    // Admin cannot remove own Admin role
    if ($id > 0 && $id === (int)$_SESSION['STF_ID']) {
        $role = 'Admin';
    }

    $roleMap = array(
        'admin'      => 'Admin',
        'cashier'    => 'Cashier',
        'gatekeeper' => 'Gate keeper',
    );
    $roleKey = strtolower(str_replace(' ', '', $role));
    if (!isset($roleMap[$roleKey])) {
        done(false, '', 'liststaff.php');
    }
    $role = $roleMap[$roleKey];

    if ($name === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || ($id === 0 && $raw === '')) {
        done(false, '', 'liststaff.php');
    }

    $hash = ($raw !== '') ? password_hash($raw, PASSWORD_DEFAULT) : '';
    $pic  = upload('fpic', 'uploads', 'stf');

    if ($id === 0)
    {
        $picVal = ($pic !== '') ? $pic : 'default.png';
        $stmt   = mysqli_prepare(
            $dbc,
            'INSERT INTO staff (STF_NAME, STF_ROLE, STF_EMAIL, STF_PHONE_NUM, STF_PASS, STF_PROFILE_PIC)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'ssssss', $name, $role, $email, $phone, $hash, $picVal);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    else
    {
        $sets   = array('STF_NAME = ?', 'STF_ROLE = ?', 'STF_PHONE_NUM = ?', 'STF_EMAIL = ?');
        $params = array($name, $role, $phone, $email);
        $types  = 'ssss';

        if ($hash !== '') {
            $sets[]   = 'STF_PASS = ?';
            $params[] = $hash;
            $types   .= 's';
        }
        if ($pic !== '') {
            $sets[]   = 'STF_PROFILE_PIC = ?';
            $params[] = $pic;
            $types   .= 's';
        }

        $params[] = $id;
        $types   .= 'i';

        $sql  = 'UPDATE staff SET '.implode(', ', $sets).' WHERE STF_ID = ?';
        $stmt = mysqli_prepare($dbc, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($ok && $id === (int)$_SESSION['STF_ID']) {
            $_SESSION['STF_NAME'] = $name;
        }
    }

    done($ok, 'Staff saved.', 'liststaff.php');
?>