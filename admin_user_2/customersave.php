<?php
    include 'functions.php'; requireAdmin(); $dbc = connectDB();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfVerify()) { done(false, '', 'listcustomer.php'); }

    $id     = (int)($_POST['fid'] ?? 0);
    $name   = trim((string)($_POST['fname'] ?? ''));
    $nat    = trim((string)($_POST['fnat'] ?? ''));
    $rawGen = (string)($_POST['fgender'] ?? '');
    $gender = in_array($rawGen, array('Male', 'Female', ''), true) ? $rawGen : 'Male';
    $phone  = trim((string)($_POST['fphone'] ?? ''));
    $email  = trim((string)($_POST['femail'] ?? ''));
    $pass   = (string)($_POST['fpassword'] ?? '');

    if ($id <= 0 || $name === '' || $nat === '') { done(false, '', 'listcustomer.php'); }

    // Check existing record to know whether this is a registered account or guest/walk-in
    $chk = mysqli_prepare($dbc, 'SELECT CUS_PASS FROM customer WHERE CUS_ID = ? LIMIT 1');
    mysqli_stmt_bind_param($chk, 'i', $id);
    mysqli_stmt_execute($chk);
    $chkRes = mysqli_stmt_get_result($chk);
    $cur    = $chkRes ? mysqli_fetch_assoc($chkRes) : null;
    mysqli_stmt_close($chk);
    if (!$cur) { done(false, '', 'listcustomer.php'); }

    $isRegistered = (trim((string)$cur['CUS_PASS']) !== '' || $pass !== '');
    if ($isRegistered && ($phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        done(false, '', 'viewcustomer.php?id='.$id);
    }
    if (!$isRegistered && $email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        done(false, '', 'viewcustomer.php?id='.$id);
    }

    $sets   = array('CUS_NAME = ?', 'CUS_NATIONALITY = ?', 'CUS_GENDER = ?', 'CUS_PHONE_NUM = ?', 'CUS_EMAIL = ?');
    $params = array($name, $nat, $gender, $phone, $email);
    $types  = 'sssss';

    if ($pass !== '') {
        $sets[]   = 'CUS_PASS = ?';
        $params[] = password_hash($pass, PASSWORD_DEFAULT);
        $types   .= 's';
    }
    $p = upload('fpic', 'uploads', 'cus');
    if ($p !== '') {
        $sets[]   = 'CUS_PROFILE_PIC = ?';
        $params[] = $p;
        $types   .= 's';
    }
    $ic = upload('fic', 'uploads/ic', 'ic');
    if ($ic !== '') {
        $sets[]   = 'CUS_IC_PIC = ?';
        $params[] = $ic;
        $types   .= 's';
    }

    $params[] = $id;
    $types   .= 'i';

    $sql  = 'UPDATE customer SET '.implode(', ', $sets).' WHERE CUS_ID = ?';
    $stmt = mysqli_prepare($dbc, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    done($ok, 'Customer saved.', 'viewcustomer.php?id='.$id);
?>