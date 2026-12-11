<?php
    include 'functions.php'; requireAdmin(); $dbc = connectDB();
    $find   = trim((string)($_GET['find'] ?? ''));
    $filter = (string)($_GET['filter'] ?? 'registered');
    if (!in_array($filter, array('registered', 'guest', 'all'), true)) { $filter = 'registered'; }

    $cntReg   = (int)one($dbc, "SELECT COUNT(*) FROM customer WHERE CUS_PASS <> ''");
    $cntGuest = (int)one($dbc, "SELECT COUNT(*) FROM customer WHERE CUS_PASS = ''");
    $cntAll   = $cntReg + $cntGuest;

    $conds  = array();
    $params = array();
    $types  = '';

    if ($filter === 'registered') { $conds[] = "CUS_PASS <> ''"; }
    elseif ($filter === 'guest')  { $conds[] = "CUS_PASS = ''"; }

    if ($find !== '') {
        $like   = '%'.$find.'%';
        $digits = preg_replace('/\D/', '', $find);
        if ($digits !== '') {
            $conds[]  = '(CUS_NAME LIKE ? OR CUS_EMAIL LIKE ? OR CUS_ID = ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = (int)$digits;
            $types   .= 'ssi';
        } else {
            $conds[]  = '(CUS_NAME LIKE ? OR CUS_EMAIL LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $types   .= 'ss';
        }
    }

    $whereSql = $conds ? ('WHERE '.implode(' AND ', $conds)) : '';
    $sql      = "SELECT * FROM customer $whereSql ORDER BY CUS_ID DESC LIMIT 100";
    $stmt     = mysqli_prepare($dbc, $sql);
    if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : array();
    mysqli_stmt_close($stmt);

    pageTop('Customer Account Management', '', true, $dbc);
?>
<form method="get" class="top" style="flex-wrap:wrap;gap:14px">
<input type="hidden" name="filter" value="<?=h($filter);?>">
<div class="find"><label for="find">Find customer</label><input type="text" id="find" name="find" value="<?=h($find);?>"><button>Find</button></div>
<div class="tabs" style="margin-left:auto">
    <a class="<?=$filter==='registered'?'on':'';?>" href="listcustomer.php?filter=registered&find=<?=urlencode($find);?>">Registered (<?=$cntReg;?>)</a>
    <a class="<?=$filter==='guest'?'on':'';?>" href="listcustomer.php?filter=guest&find=<?=urlencode($find);?>">Guest / Walk-in (<?=$cntGuest;?>)</a>
    <a class="<?=$filter==='all'?'on':'';?>" href="listcustomer.php?filter=all&find=<?=urlencode($find);?>">All (<?=$cntAll;?>)</a>
</div>
</form>
<div class="cards">
<?php
    if (!$rows) {
        print '<p class="cnt" style="font-size:15px">No customer records found.</p>';
    }
    foreach ($rows as $row)
    {
        $isGuest = trim((string)$row['CUS_PASS']) === '';
        $phone   = trim((string)$row['CUS_PHONE_NUM']);
        $email   = trim((string)$row['CUS_EMAIL']);
        print '<div class="pcard"><details class="dots"><summary aria-label="Options">&bull;&bull;&bull;</summary><div><a href="viewcustomer.php?id='.(int)$row['CUS_ID'].'">View</a></div></details>'
        .pic($row['CUS_PROFILE_PIC'], $row['CUS_NAME'], 86).'<h4>'.h($row['CUS_NAME']).'</h4>'
        .($isGuest ? '<div class="role">Guest / Walk-in</div>' : '<div class="role">Registered</div>')
        .'<div class="ln">'.icon('id', 18).h(fid('CUS', $row['CUS_ID'])).'</div>'
        .'<div class="ln">'.icon('tel', 18).h($phone !== '' ? $phone : '-').'</div>'
        .'<div class="ln">'.icon('mail', 18).h($email !== '' ? $email : '-').'</div>'
        .'<div class="act">'
        .($phone !== '' ? '<a href="tel:'.h($phone).'" aria-label="Call">'.icon('tel', 22).'</a>' : '<span style="opacity:.3">'.icon('tel', 22).'</span>')
        .($email !== '' ? '<a href="https://mail.google.com/mail/?view=cm&fs=1&to='.urlencode($email).'" target="_blank" rel="noopener" aria-label="Email">'.icon('mail', 22).'</a>' : '<span style="opacity:.3">'.icon('mail', 22).'</span>')
        .'</div></div>';
    }
    if (count($rows) == 100) { print '<p class="cnt" style="font-size:13px">Showing the first 100 results. Use Find to narrow down.</p>'; }
?>
</div></div></body></html>