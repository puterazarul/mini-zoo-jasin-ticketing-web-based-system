<?php
    require_once 'functions.php';
    date_default_timezone_set('Asia/Kuala_Lumpur');

    if (!function_exists('staffDB')) {
        function staffDB() {
            $d = connectDB();
            mysqli_set_charset($d, 'utf8mb4');
            mysqli_query($d, "SET time_zone = '+08:00'");
            return $d;
        }
    }

    if (!function_exists('csrfToken')) {
        function csrfToken() {
            if (empty($_SESSION['admin_csrf'])) {
                $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
            }
            return $_SESSION['admin_csrf'];
        }
    }

    if (!function_exists('csrfField')) {
        function csrfField() {
            return '<input type="hidden" name="csrf_token" value="' . h(csrfToken()) . '">';
        }
    }

    if (!function_exists('csrfVerify')) {
        function csrfVerify($token = null) {
            $submitted = ($token !== null) ? (string)$token : (string)($_POST['csrf_token'] ?? '');
            return !empty($_SESSION['admin_csrf']) && hash_equals($_SESSION['admin_csrf'], $submitted);
        }
    }

    if (!function_exists('roleKey')) {
        function roleKey($r) {
            return strtolower(str_replace(' ', '', (string)$r));
        }
    }

    if (!function_exists('requireStaff')) {
        function requireStaff($allowed = array('staff', 'cashier', 'gatekeeper', 'admin')) {
            $role = roleKey($_SESSION['STF_ROLE'] ?? '');
            if (empty($_SESSION['STF_ID']) || !in_array($role, $allowed, true)) {
                print '<script>alert("Please log in first.");window.location.assign("frmlogin.php");</script>';
                exit;
            }
        }
    }

    function oops($m) {
        print '<script>alert(' . json_encode($m) . ');history.back();</script>';
        exit;
    }

    function staffTop($title, $sub = '', $back = '', $dbc = null) {
        $key  = roleKey($_SESSION['STF_ROLE']);
        $page = basename($_SERVER['PHP_SELF']);
        $conn = $dbc ?: staffDB();

        $me    = null;
        $stfId = (int)$_SESSION['STF_ID'];
        $stmt  = mysqli_prepare($conn, 'SELECT STF_NAME, STF_ROLE, STF_PROFILE_PIC FROM staff WHERE STF_ID = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $stfId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $me  = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
        }
        if (!$me) {
            $me = array(
                'STF_NAME'        => $_SESSION['STF_NAME'] ?? '',
                'STF_ROLE'        => $_SESSION['STF_ROLE'] ?? '',
                'STF_PROFILE_PIC' => '',
            );
        }

        $menu = ($key === 'cashier')
            ? array('sellticket.php' => array('Ticket sale', 'tick'), 'recentsales.php' => array('Recent sales', 'rep'))
            : array('scanticket.php' => array('Ticket scan', 'tick'));
        $on = ($page === 'staffprofile.php' || $page === 'ticketprint.php') ? key($menu) : $page;

        print '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>' . h($title) . '</title><meta name="viewport" content="width=device-width, initial-scale=1">
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="staff.css"></head><body>
        <div class="side"><div class="me"><a class="pic" href="staffprofile.php" aria-label="My profile">' . pic($me['STF_PROFILE_PIC'], $me['STF_NAME'], 88) . '<span class="dot"></span></a>
        <a href="staffprofile.php" style="text-decoration:none"><b>' . h($me['STF_NAME']) . '</b></a><small>' . h($me['STF_ROLE']) . '</small></div><div class="menu">Main menu</div>';
        foreach ($menu as $file => $m) {
            print '<a class="nav ' . ($on === $file ? 'on' : '') . '" href="' . $file . '">' . icon($m[1], 26) . $m[0] . '</a>';
        }
        print '<a class="out" href="#" onclick="outBox.showModal();return false">' . icon('out', 26) . 'Log Out</a></div>
        <dialog id="outBox"><div class="dic">' . icon('out', 56) . '</div><b class="rt">Log Out</b><p>Are you sure want to log out?</p><form action="logout.php"><button class="red">Log Out</button></form>
        <button type="button" class="grey" onclick="outBox.close()">Cancel</button></dialog><div class="main">';
        if ($back !== '') {
            print '<a class="back" href="' . h($back) . '" aria-label="Back">' . icon('back', 30) . '</a>';
        }
        print '<h2 class="title">' . h($title) . '</h2>';
        if ($sub !== '') {
            print '<p class="sub">' . h($sub) . '</p>';
        }
    }

    // Total valid zoo entries today (used consistently by scanner.php and scanticket.php)
    function todayEnteredCount($dbc) {
        $res = mysqli_query($dbc, "SELECT COUNT(*) AS c FROM entry_log WHERE ENT_STATUS = 'Entered' AND DATE(ENT_DATETIME) = CURDATE()");
        $row = $res ? mysqli_fetch_assoc($res) : null;
        return $row ? (int)$row['c'] : 0;
    }

    // Gate scans of the logged-in gate keeper today (newest first)
    function scans($dbc, $n) {
        $stfId = (int)$_SESSION['STF_ID'];
        $limit = max(1, (int)$n);
        $stmt  = mysqli_prepare(
            $dbc,
            'SELECT e.ENT_DATETIME, e.TIC_ID, t.TIC_TYPE, e.ENT_STATUS
             FROM entry_log e
             JOIN ticket t ON t.TIC_ID = e.TIC_ID
             WHERE e.STF_ID = ? AND DATE(e.ENT_DATETIME) = CURDATE()
             ORDER BY e.ENT_ID DESC
             LIMIT ?'
        );
        mysqli_stmt_bind_param($stmt, 'ii', $stfId, $limit);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : array();
        mysqli_stmt_close($stmt);
        return $rows;
    }

    // Accepts "TIC2011" (QR code) or "2011" (typed). Transaction-safe against concurrent scans.
    function checkTicket($dbc, $raw) {
        $id = (int)preg_replace('/\D/', '', (string)$raw);
        if ($id <= 0) {
            return array(
                'ok'      => false,
                'msg'     => 'Ticket not found',
                'code'    => mb_substr(trim((string)$raw), 0, 20),
                'type'    => '',
                'time'    => date('g:i A'),
                'entered' => todayEnteredCount($dbc),
            );
        }

        $stfId = (int)$_SESSION['STF_ID'];
        mysqli_begin_transaction($dbc);
        try {
            $stmt = mysqli_prepare($dbc, 'SELECT TIC_ID, TIC_TYPE, TIC_STATUS, TIC_VISIT_DATE FROM ticket WHERE TIC_ID = ? FOR UPDATE');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $t   = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);

            if (!$t) {
                mysqli_rollback($dbc);
                return array(
                    'ok'      => false,
                    'msg'     => 'Ticket not found',
                    'code'    => mb_substr(trim((string)$raw), 0, 20),
                    'type'    => '',
                    'time'    => date('g:i A'),
                    'entered' => todayEnteredCount($dbc),
                );
            }

            $why = '';
            if ($t['TIC_STATUS'] === 'Cancelled') {
                $why = 'Ticket cancelled';
            } elseif ($t['TIC_STATUS'] === 'Used') {
                $why = 'Ticket already used';
            } elseif ($t['TIC_STATUS'] !== 'Active') {
                $why = 'Ticket not valid';
            } elseif ($t['TIC_VISIT_DATE'] !== date('Y-m-d')) {
                $why = 'Visit date is ' . date('j M Y', strtotime($t['TIC_VISIT_DATE']));
            }

            $ok        = ($why === '');
            $entStatus = $ok ? 'Entered' : 'Denied';

            $logStmt = mysqli_prepare(
                $dbc,
                'INSERT INTO entry_log (ENT_DATETIME, ENT_STATUS, TIC_ID, STF_ID) VALUES (NOW(), ?, ?, ?)'
            );
            mysqli_stmt_bind_param($logStmt, 'sii', $entStatus, $id, $stfId);
            $saved = mysqli_stmt_execute($logStmt);
            mysqli_stmt_close($logStmt);

            if ($saved && $ok) {
                $upStmt = mysqli_prepare($dbc, "UPDATE ticket SET TIC_STATUS = 'Used' WHERE TIC_ID = ?");
                mysqli_stmt_bind_param($upStmt, 'i', $id);
                $saved = mysqli_stmt_execute($upStmt);
                mysqli_stmt_close($upStmt);
            }

            if (!$saved) {
                mysqli_rollback($dbc);
                return array(
                    'ok'      => false,
                    'msg'     => 'Could not save scan. Try again.',
                    'code'    => fid('TIC', $id),
                    'type'    => $t['TIC_TYPE'],
                    'time'    => date('g:i A'),
                    'entered' => todayEnteredCount($dbc),
                );
            }

            mysqli_commit($dbc);
            return array(
                'ok'      => $ok,
                'msg'     => $ok ? 'Valid - let them in' : $why,
                'code'    => fid('TIC', $id),
                'type'    => $t['TIC_TYPE'],
                'time'    => date('g:i A'),
                'entered' => todayEnteredCount($dbc),
            );
        } catch (Throwable $e) {
            mysqli_rollback($dbc);
            return array(
                'ok'      => false,
                'msg'     => 'Could not check ticket. Try again.',
                'code'    => fid('TIC', $id),
                'type'    => '',
                'time'    => date('g:i A'),
                'entered' => todayEnteredCount($dbc),
            );
        }
    }
?>