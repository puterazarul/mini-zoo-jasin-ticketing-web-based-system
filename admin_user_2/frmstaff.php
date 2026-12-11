<?php
    // add new staff, view/update staff, and staff/admin profile
    include 'functions.php';
    require_once 'staffcommon.php';
    requireStaff();
    $dbc = connectDB();

    $isAdmin = (roleKey($_SESSION['STF_ROLE'] ?? '') === 'admin');
    $sid = (int)($_GET['id'] ?? 0);
    if ($sid === 0 && !$isAdmin) {
        $sid = (int)($_SESSION['STF_ID'] ?? 0);
    }

    $row = null;
    if ($sid > 0) {
        $stmt = mysqli_prepare($dbc, 'SELECT * FROM staff WHERE STF_ID = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'i', $sid);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }

    $mine  = $row && ((int)$row['STF_ID'] === (int)$_SESSION['STF_ID']);
    $roles = array('Admin', 'Staff', 'Cashier', 'Gate keeper');
    $curRoleKey = $row ? strtolower(str_replace(' ', '', (string)$row['STF_ROLE'])) : '';

    pageTop($mine ? 'Profile' : ($row ? 'Staff Account Management' : 'Add New Staff'), $mine ? '' : 'liststaff.php', true, $dbc);
    $code = $row ? fid('STF', $row['STF_ID']) : 'New';
?>
<form method="post" action="staffsave.php" enctype="multipart/form-data" class="detail">
<?=csrfField();?>
<input type="hidden" name="fold" value="<?=$row ? (int)$row['STF_ID'] : '';?>">
<div class="who w">
    <div class="picwrap"><?=pic($row['STF_PROFILE_PIC'] ?? '', $row['STF_NAME'] ?? '?', 186);?>
    <label class="pen" title="Change photo"><input type="file" name="fpic" accept="image/*" hidden onchange="this.form.requestSubmit()"><?=icon('pen', 18);?></label></div>
    <div class="idl"><?=icon('id', 18);?> <?=h($code);?> <button type="button" aria-label="Copy ID" onclick="navigator.clipboard.writeText('<?=h($code);?>')"><?=icon('copy', 16);?></button></div>
    <div class="nm"><?=h($row['STF_NAME'] ?? 'New staff');?></div><div class="rl"><?=h($row['STF_ROLE'] ?? '');?></div>
</div>
<div class="fields">
<div class="frow"><label for="fname">Full name</label><input id="fname" name="fname" value="<?=h($row['STF_NAME'] ?? '');?>" required></div>
<div class="frow"><label for="frole">Role</label>
<?php if ($mine): ?>
    <input id="frole" name="frole" value="<?=h($row['STF_ROLE']);?>" readonly required>
<?php else: ?>
    <select id="frole" name="frole" required>
        <option value="" disabled <?=$curRoleKey === '' ? 'selected' : '';?>>Select role</option>
        <?php foreach ($roles as $x): ?>
            <?php $optKey = strtolower(str_replace(' ', '', $x)); ?>
            <option value="<?=h($x);?>" <?=$curRoleKey === $optKey ? 'selected' : '';?>><?=h($x);?></option>
        <?php endforeach; ?>
    </select>
<?php endif; ?>
</div>
<div class="frow"><label for="fphone">Phone number</label><input id="fphone" type="tel" name="fphone" value="<?=h($row['STF_PHONE_NUM'] ?? '');?>" required></div>
<div class="frow"><label for="femail">Email</label><input id="femail" type="email" name="femail" value="<?=h($row['STF_EMAIL'] ?? '');?>" required></div>
<div class="frow"><label for="fpassword">Password</label><input id="fpassword" type="password" name="fpassword" autocomplete="new-password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" title="<?=$row ? 'Leave blank to keep the current password' : '';?>" <?=$row ? '' : 'required';?>></div>
<button class="btn save">Save</button>
</div>
</form>
<?php if ($row && !$mine && $isAdmin) { print delButton('staff', $row['STF_ID']); } ?>
</div></body></html>