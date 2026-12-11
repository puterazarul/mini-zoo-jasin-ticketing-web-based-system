<?php
    include 'functions.php'; requireAdmin(); $dbc = connectDB();
    $find = trim((string)($_GET['find'] ?? ''));
    $sort = (($_GET['sort'] ?? '') === 'STF_NAME') ? 'STF_NAME' : 'STF_ID';

    $params = array();
    $types  = '';
    $where  = '';
    if ($find !== '') {
        $like   = '%'.$find.'%';
        $digits = preg_replace('/\D/', '', $find);
        if ($digits !== '') {
            $where    = 'WHERE STF_NAME LIKE ? OR STF_EMAIL LIKE ? OR STF_ID = ?';
            $params[] = $like;
            $params[] = $like;
            $params[] = (int)$digits;
            $types    = 'ssi';
        } else {
            $where    = 'WHERE STF_NAME LIKE ? OR STF_EMAIL LIKE ?';
            $params[] = $like;
            $params[] = $like;
            $types    = 'ss';
        }
    }

    $stmt = mysqli_prepare($dbc, "SELECT * FROM staff $where ORDER BY $sort");
    if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : array();
    mysqli_stmt_close($stmt);

    pageTop('Staff Account Management', '', true, $dbc);
?>
<form method="get" class="top">
<div class="find"><label for="find">Find staff</label><input type="text" id="find" name="find" value="<?=h($find);?>"><button>Find</button></div>
<a class="btn" href="frmstaff.php">Add new staff</a><span class="cnt">Staff (<?=count($rows);?>)</span>
<label class="sort">Sort By <select name="sort" onchange="this.form.submit()"><option value="STF_ID">Id num</option><option value="STF_NAME" <?=$sort=='STF_NAME'?'selected':'';?>>Staff name</option></select></label>
</form>
<div class="cards">
<?php
    foreach ($rows as $row)
    {
        print '<div class="pcard"><details class="dots"><summary aria-label="Options">&bull;&bull;&bull;</summary><div><a href="frmstaff.php?id='.(int)$row['STF_ID'].'">Edit</a></div></details>'
        .pic($row['STF_PROFILE_PIC'], $row['STF_NAME'], 86).'<h4>'.h($row['STF_NAME']).'</h4><div class="role">'.h($row['STF_ROLE']).'</div>
        <div class="ln">'.icon('id', 18).h(fid('STF', $row['STF_ID'])).'</div><div class="ln">'.icon('tel', 18).h($row['STF_PHONE_NUM']).'</div><div class="ln">'.icon('mail', 18).h($row['STF_EMAIL']).'</div>
        <div class="act"><a href="tel:'.h($row['STF_PHONE_NUM']).'" aria-label="Call">'.icon('tel', 22).'</a>
        <a href="https://mail.google.com/mail/?view=cm&fs=1&to='.urlencode($row['STF_EMAIL']).'" target="_blank" rel="noopener" aria-label="Email">'.icon('mail', 22).'</a></div></div>';
    }
?>
</div></div></body></html>