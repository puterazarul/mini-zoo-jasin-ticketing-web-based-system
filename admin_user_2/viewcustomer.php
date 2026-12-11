<?php
    include 'functions.php'; requireAdmin(); $dbc = connectDB();
    $id   = (int)($_GET['id'] ?? 0);
    $stmt = mysqli_prepare($dbc, 'SELECT * FROM customer WHERE CUS_ID = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$row) { header('Location: listcustomer.php'); exit; }
    $isGuest = trim((string)$row['CUS_PASS']) === '';
    $backUrl = $isGuest ? 'listcustomer.php?filter=guest' : 'listcustomer.php?filter=registered';
    pageTop('Customer Account Management', $backUrl, true, $dbc);
    $code = fid('CUS', $row['CUS_ID']);
?>
<form method="post" action="customersave.php" enctype="multipart/form-data" class="detail" style="background:none;padding:0">
<?=csrfField();?>
<input type="hidden" name="fid" value="<?=(int)$row['CUS_ID'];?>">
<div class="who">
    <div class="picwrap"><?=pic($row['CUS_PROFILE_PIC'], $row['CUS_NAME'], 186);?>
    <label class="pen" title="Change photo"><input type="file" name="fpic" accept="image/*" hidden onchange="this.form.requestSubmit()"><?=icon('pen', 18);?></label></div>
    <div class="idl"><?=icon('id', 18);?> <?=h($code);?> <button type="button" aria-label="Copy ID" onclick="navigator.clipboard.writeText('<?=h($code);?>')"><?=icon('copy', 16);?></button></div>
    <div class="nm"><?=h($row['CUS_NAME']);?></div>
    <div class="rl"><?=h($row['CUS_EMAIL'] !== '' ? $row['CUS_EMAIL'] : ($isGuest ? 'Guest / Walk-in' : '-'));?></div>
    <div class="smallbtns"><span class="bx"><?=icon('id', 26);?></span>
    <?php if (!empty($row['CUS_IC_PIC'])) { print '<a class="bx" href="icview.php?id='.(int)$row['CUS_ID'].'" target="_blank" rel="noopener">Check IC picture</a>'; } else { print '<span class="bx" style="color:#888">No IC picture</span>'; } ?>
    <label class="bx" title="Upload IC picture" style="cursor:pointer"><input type="file" name="fic" accept="image/*" hidden onchange="this.form.requestSubmit()"><?=icon('up', 26);?></label></div>
</div>
<div class="fields" style="background:none">
<div class="frow"><label for="fname">Full name</label><input id="fname" name="fname" value="<?=h($row['CUS_NAME']);?>" required></div>
<div class="frow"><label for="fnat">Nationality</label><input id="fnat" name="fnat" value="<?=h($row['CUS_NATIONALITY']);?>" style="width:260px" required>
<select name="fgender" aria-label="Gender">
    <?php if ($row['CUS_GENDER'] === '') { print '<option value="" selected>-</option>'; } ?>
    <?php foreach (array('Male','Female') as $g) { print '<option value="'.$g.'" '.($row['CUS_GENDER'] == $g ? 'selected' : '').'>'.$g.'</option>'; } ?>
</select></div>
<div class="frow"><label for="fphone">Phone number</label><input id="fphone" type="tel" name="fphone" value="<?=h($row['CUS_PHONE_NUM']);?>" <?=$isGuest?'':'required';?>></div>
<div class="frow"><label for="femail">Email</label><input id="femail" type="email" name="femail" value="<?=h($row['CUS_EMAIL']);?>" <?=$isGuest?'':'required';?>></div>
<div class="frow"><label for="fpassword">Password</label><input id="fpassword" type="password" name="fpassword" autocomplete="new-password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" title="Leave blank to keep the current password"></div>
<button class="btn save">Save</button>
</div>
</form>
<?=delButton('customer', $id);?>
</div></body></html>