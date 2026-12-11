<?php
    include 'staffcommon.php';
    requireStaff(array('cashier', 'gatekeeper'));
    $dbc   = staffDB();
    $stfId = (int)$_SESSION['STF_ID'];

    $stmt = mysqli_prepare($dbc, 'SELECT * FROM staff WHERE STF_ID = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $stfId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$row) {
        header('Location: logout.php');
        exit;
    }

    $code = fid('STF', $row['STF_ID']);
    $back = (roleKey($row['STF_ROLE']) === 'gatekeeper') ? 'scanticket.php' : 'sellticket.php';
    staffTop('Profile', '', $back, $dbc);
?>
<div class="detail ro" style="margin-left:0">
<div class="who w">
    <div class="picwrap"><?=pic($row['STF_PROFILE_PIC'], $row['STF_NAME'], 186);?></div>
    <div class="idl"><?=icon('id', 18);?> <?=h($code);?> <button type="button" aria-label="Copy ID" onclick="navigator.clipboard.writeText('<?=h($code);?>')"><?=icon('copy', 16);?></button></div>
    <div class="nm"><?=h($row['STF_NAME']);?></div><div class="rl"><?=h($row['STF_ROLE']);?></div>
</div>
<div class="fields">
<div class="frow"><label>Full name</label><input value="<?=h($row['STF_NAME']);?>" readonly></div>
<div class="frow"><label>Role</label><input value="<?=h($row['STF_ROLE']);?>" readonly></div>
<div class="frow"><label>Phone number</label><input value="<?=h($row['STF_PHONE_NUM']);?>" readonly></div>
<div class="frow"><label>Email</label><input value="<?=h($row['STF_EMAIL']);?>" readonly></div>
<div class="frow"><label>Password</label><input type="password" value="" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" readonly></div>
</div>
</div>
</div></body></html>