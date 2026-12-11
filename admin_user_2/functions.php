<?php
    if (session_status() == PHP_SESSION_NONE) { session_start(); }
    date_default_timezone_set('Asia/Kuala_Lumpur');

    function connectDB()
    {
        mysqli_report(MYSQLI_REPORT_OFF);
        $dbc = mysqli_connect("localhost", "root", "", "Jasin_Mini_Zoo");
        if (mysqli_connect_errno()) { die("Failed to connect to MySQL: ".mysqli_connect_error()); }
        mysqli_set_charset($dbc, 'utf8mb4');
        mysqli_query($dbc, "SET time_zone = '+08:00'");
        return $dbc;
    }

    if (!function_exists('staffDB')) {
        function staffDB()
        {
            return connectDB();
        }
    }

    if (!function_exists('roleKey')) {
        function roleKey($r)
        {
            return strtolower(str_replace(' ', '', (string)$r));
        }
    }

    function isAdmin()
    {
        return !empty($_SESSION['STF_ID']) && roleKey($_SESSION['STF_ROLE'] ?? '') === 'admin';
    }

    function requireAdmin()
    {
        if (empty($_SESSION['STF_ID']) || roleKey($_SESSION['STF_ROLE'] ?? '') !== 'admin')
        {
            print '<script>alert("Please log in first.");window.location.assign("frmlogin.php");</script>';
            exit;
        }
    }

    function requireStaff()
    {
        $role = roleKey($_SESSION['STF_ROLE'] ?? '');
        if (empty($_SESSION['STF_ID']) || !in_array($role, array('staff', 'cashier', 'gatekeeper', 'admin'), true))
        {
            print '<script>alert("Please log in first.");window.location.assign("frmlogin.php");</script>';
            exit;
        }
    }

    function requireOnlyAdmin()
    {
        requireAdmin();
        if (!isAdmin())
        {
            print '<script>alert("Access denied. Admin only.");window.location.assign("admin_dashboard.php");</script>';
            exit;
        }
    }

    function csrfToken()
    {
        if (empty($_SESSION['admin_csrf'])) { $_SESSION['admin_csrf'] = bin2hex(random_bytes(32)); }
        return $_SESSION['admin_csrf'];
    }
    function csrfField()
    {
        return '<input type="hidden" name="csrf_token" value="'.h(csrfToken()).'">';
    }
    function csrfVerify($token = null)
    {
        $submitted = ($token !== null) ? (string)$token : (string)($_POST['csrf_token'] ?? '');
        return !empty($_SESSION['admin_csrf']) && hash_equals($_SESSION['admin_csrf'], $submitted);
    }

    // safe text for SQL and for HTML
    function clean($dbc, $v) { return mysqli_real_escape_string($dbc, trim((string)$v)); }
    function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
    function one($dbc, $sql)
    {
        $res = mysqli_query($dbc, $sql);
        if (!$res) { return null; }
        $row = mysqli_fetch_row($res);
        return $row ? $row[0] : null;
    }
    // STF0045 / CUS1336 style ids shown in the GUI
    function fid($prefix, $n) { return $prefix.str_pad((int)$n, 4, '0', STR_PAD_LEFT); }

    function done($ok, $msg, $go)
    {
        $m = $ok ? $msg : 'Failed. Check the data, or this record is linked to other records.';
        print '<script>alert('.json_encode($m).');window.location.assign('.json_encode($go).');</script>';
        exit;
    }

    // simple line icons (same look as the GUI slides)
    function icon($n, $s = 24)
    {
        $p = array(
        'dash'=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'staff'=>'<circle cx="8" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M2 20c0-4 3-6 6-6s6 2 6 6M15 14c3 0 6 1.5 7 5"/>',
        'cust'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21c0-5 4-8 8-8s8 3 8 8"/>',
        'tick'=>'<path d="M3 8h18v3a2 2 0 000 4v3H3v-3a2 2 0 000-4z"/><path d="M9 8v10" stroke-dasharray="2 2"/>',
        'promo'=>'<path d="M3 8h18v3a2 2 0 000 4v3H3v-3a2 2 0 000-4z"/><path d="M10 15l4-6M10 10h.01M14 14h.01"/>',
        'rep'=>'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 17v-4M12 17V9M16 17v-6"/>',
        'sales'=>'<path d="M6 3h9l4 4v14H6z"/><path d="M13 9h-2.5a1.5 1.5 0 000 3h1a1.5 1.5 0 010 3H9M12 7.5v9"/>',
        'visit'=>'<rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M13 8h4M13 12h4M7 16h10"/>',
        'out'=>'<path d="M10 4H5v16h5M14 8l5 4-5 4M19 12H9"/>',
        'tel'=>'<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/>',
        'mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 7 9-7"/>',
        'pen'=>'<path d="M4 20l1-4L16 5l3 3L8 19z"/>',
        'bin'=>'<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        'id'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M14 10h4M14 14h4M6 16c1-2 5-2 6 0"/>',
        'copy'=>'<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 00-1-1H5a1 1 0 00-1 1v10a1 1 0 001 1h3"/>',
        'up'=>'<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'back'=>'<path d="M20 12H4M10 6l-6 6 6 6"/>',
        'line'=>'<path d="M3 18l5-9 5 6 4-8 4 11"/><circle cx="8" cy="9" r="1.5"/><circle cx="13" cy="15" r="1.5"/><circle cx="17" cy="7" r="1.5"/>',
        'bars'=>'<path d="M4 20V4M4 20h16M8 8h8M8 12h5M8 16h10"/>',
        'pie'=>'<circle cx="12" cy="12" r="9"/><path d="M12 3v9h9"/>');
        return '<svg width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p[$n].'</svg>';
    }

    // profile picture, or the first letter of the name when there is none
    function pic($file, $name, $sz = 86)
    {
        $f = basename((string)$file);
        $st = 'width:'.$sz.'px;height:'.$sz.'px';
        if ($f != '' && $f != 'default.png' && is_file(__DIR__.'/uploads/'.$f))
        { return '<img class="ph" style="'.$st.'" src="uploads/'.rawurlencode($f).'" alt="">'; }
        return '<div class="ph av" style="'.$st.';line-height:'.$sz.'px;font-size:'.round($sz * 0.4).'px">'.h(strtoupper(substr((string)$name, 0, 1))).'</div>';
    }

    // save an uploaded picture (jpg/png/gif/webp, max 2 MB). Returns the new file name or ''
    function upload($field, $dir, $prefix)
    {
        if (empty($_FILES[$field]) || $_FILES[$field]['error'] != UPLOAD_ERR_OK || $_FILES[$field]['size'] > 2 * 1024 * 1024) { return ''; }
        $info = @getimagesize($_FILES[$field]['tmp_name']);
        $ext = array(IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_GIF=>'gif', IMAGETYPE_WEBP=>'webp');
        if (!$info || !isset($ext[$info[2]])) { return ''; }
        $path = __DIR__.'/'.$dir;
        if (!is_dir($path)) { mkdir($path, 0755, true); }
        $name = $prefix.'_'.bin2hex(random_bytes(6)).'.'.$ext[$info[2]];
        return move_uploaded_file($_FILES[$field]['tmp_name'], $path.'/'.$name) ? $name : '';
    }

    function pageTop($title, $back = '', $showTitle = true, $dbc = null)
    {
        $page  = basename($_SERVER['PHP_SELF']);
        $conn  = $dbc ?: connectDB();
        $stfId = trim((string)($_SESSION['STF_ID'] ?? ''));
        $me    = null;
        if ($stfId !== '') {
            $stmt = mysqli_prepare($conn, 'SELECT STF_NAME, STF_EMAIL, STF_PROFILE_PIC FROM staff WHERE STF_ID = ? LIMIT 1');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 's', $stfId);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $me  = $res ? mysqli_fetch_assoc($res) : null;
                mysqli_stmt_close($stmt);
            }
        }
        if (!$me) { $me = array('STF_NAME'=>$_SESSION['STF_NAME'] ?? '', 'STF_EMAIL'=>'', 'STF_PROFILE_PIC'=>''); }
        $same = array('frmstaff.php'=>'liststaff.php', 'emailstaff.php'=>'liststaff.php', 'viewcustomer.php'=>'listcustomer.php');
        $on = $same[$page] ?? $page;
        if ($page == 'frmstaff.php' && (($_GET['id'] ?? '') == $_SESSION['STF_ID'])) { $on = ''; }
        print '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>'.h($title).'</title><meta name="viewport" content="width=device-width, initial-scale=1">
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="style.css"></head><body>
        <div class="side"><div class="me"><a class="pic" href="profile.php" aria-label="My profile">'.pic($me['STF_PROFILE_PIC'], $me['STF_NAME'], 88).'<span class="dot"></span></a>
        <a href="profile.php" style="text-decoration:none"><b>'.h($me['STF_NAME']).'</b></a><small>'.h($me['STF_EMAIL']).'</small></div><div class="menu">Main menu</div>';
        $menu = array('admin_dashboard.php'=>array('Dashboard','dash'), 'liststaff.php'=>array('Staff','staff'), 'listcustomer.php'=>array('Customer','cust'), 'ticketpromo.php'=>array('Ticket &amp; Promo','tick'), 'report.php'=>array('Report','rep'));
        foreach ($menu as $file => $m) { print '<a class="nav '.($on == $file ? 'on' : '').'" href="'.$file.'">'.icon($m[1], 26).$m[0].'</a>'; }
        print '<a class="out" href="#" onclick="outBox.showModal();return false">'.icon('out', 26).'Log Out</a></div>
        <dialog id="outBox"><div class="dic">'.icon('out', 56).'</div><b class="rt">Log Out</b><p>Are you sure want to log out?</p><form action="logout.php"><button class="red">Log Out</button></form>
        <button type="button" class="grey" onclick="outBox.close()">Cancel</button></dialog><div class="main">';
        if ($back != '') { print '<a class="back" href="'.h($back).'" aria-label="Back">'.icon('back', 30).'</a>'; }
        if ($showTitle) { print '<h2 class="title">'.h($title).'</h2>'; }
    }

    // remove button with pop-up confirmation ($small = trash icon only, used on the ticket and promo cards)
    function delButton($type, $id, $small = false)
    {
        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$id);
        $box = 'del'.$type.$safeId;
        $lbl = $type == 'tickettype' ? 'ticket' : $type;
        $btn = $small ? '<button type="button" class="ico red" aria-label="Remove '.$lbl.'" onclick="'.$box.'.showModal()">'.icon('bin', 20).'</button>'
                      : '<div class="rmwrap"><button type="button" class="rm" onclick="'.$box.'.showModal()">'.icon('bin', 28).'Remove '.$lbl.'</button></div>';
        return $btn.'<dialog id="'.$box.'"><div class="dic">'.icon('bin', 60).'</div><b class="rt">Remove '.$lbl.'</b><p>Are you sure want to remove this '.$lbl.'?</p>
        <form method="post" action="delete.php">'.csrfField().'<input type="hidden" name="type" value="'.h($type).'"><input type="hidden" name="id" value="'.h((string)$id).'"><button class="red">Remove</button></form>
        <button type="button" class="grey" onclick="'.$box.'.close()">Cancel</button></dialog>';
    }
?>