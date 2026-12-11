<?php
    include 'staffcommon.php';
    requireStaff('cashier');
    $dbc     = staffDB();
    $live    = '(PRM_START_DATE IS NULL OR PRM_START_DATE <= CURDATE()) AND (PRM_END_DATE IS NULL OR PRM_END_DATE >= CURDATE())';
    $methods = array('Cash', 'Credit Card', 'Online Banking', 'E-Wallet');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfVerify()) {
            oops('Invalid session token. Please refresh and try again.');
        }

        $name = trim((string)($_POST['fname'] ?? ''));
        $date = trim((string)($_POST['fdate'] ?? ''));
        $qty  = (int)($_POST['fqty'] ?? 0);
        $type = trim((string)($_POST['ftype'] ?? ''));
        $code = trim((string)($_POST['fcode'] ?? ''));
        $pay  = trim((string)($_POST['fpay'] ?? ''));

        $tStmt = mysqli_prepare($dbc, 'SELECT TYP_PRICE FROM ticket_type WHERE TYP_NAME = ? LIMIT 1');
        mysqli_stmt_bind_param($tStmt, 's', $type);
        mysqli_stmt_execute($tStmt);
        $tRes = mysqli_stmt_get_result($tStmt);
        $r    = $tRes ? mysqli_fetch_assoc($tRes) : null;
        mysqli_stmt_close($tStmt);

        if (
            $name === '' || !$r ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d') ||
            $qty < 1 || $qty > 20 || !in_array($pay, $methods, true)
        ) {
            oops('Please check the form and try again.');
        }

        $prmId = null;
        $pct   = 0.0;
        if ($code !== '') {
            $pStmt = mysqli_prepare($dbc, "SELECT PRM_ID, PRM_DISCOUNT_PCENT FROM promotion WHERE UPPER(PRM_CODE) = UPPER(?) AND $live LIMIT 1");
            mysqli_stmt_bind_param($pStmt, 's', $code);
            mysqli_stmt_execute($pStmt);
            $pRes = mysqli_stmt_get_result($pStmt);
            $p    = $pRes ? mysqli_fetch_assoc($pRes) : null;
            mysqli_stmt_close($pStmt);

            if (!$p) {
                oops('Promo code is not valid.');
            }
            $prmId = (int)$p['PRM_ID'];
            $pct   = (float)$p['PRM_DISCOUNT_PCENT'];
        }

        $each  = round((float)$r['TYP_PRICE'] * (1 - $pct / 100), 2);
        $total = round($each * $qty, 2);
        $staff = (int)$_SESSION['STF_ID'];
        $nat   = (stripos($type, 'malaysian') !== false && stripos($type, 'non') === false) ? 'Malaysian' : 'Non-Malaysian';

        mysqli_begin_transaction($dbc);
        try {
            $cStmt = mysqli_prepare(
                $dbc,
                "INSERT INTO customer (CUS_NAME, CUS_NATIONALITY, CUS_GENDER, CUS_PHONE_NUM, CUS_EMAIL, CUS_PASS, CUS_PROFILE_PIC)
                 VALUES (?, ?, '', '', '', '', 'default.png')"
            );
            mysqli_stmt_bind_param($cStmt, 'ss', $name, $nat);
            $ok  = mysqli_stmt_execute($cStmt);
            $cid = (int)mysqli_insert_id($dbc);
            mysqli_stmt_close($cStmt);

            $payStmt = mysqli_prepare(
                $dbc,
                'INSERT INTO payment (PAY_AMOUNT, PAY_DATE, PAY_TIME, PAY_METHOD) VALUES (?, CURDATE(), CURTIME(), ?)'
            );
            mysqli_stmt_bind_param($payStmt, 'ds', $total, $pay);
            $ok  = $ok && mysqli_stmt_execute($payStmt);
            $pid = (int)mysqli_insert_id($dbc);
            mysqli_stmt_close($payStmt);

            $tkStmt = mysqli_prepare(
                $dbc,
                "INSERT INTO ticket (TIC_VISIT_DATE, TIC_TYPE, TIC_PRICE, TIC_STATUS, CUS_ID, STF_ID, PRM_ID, PAY_ID)
                 VALUES (?, ?, ?, 'Active', ?, ?, ?, ?)"
            );
            for ($i = 0; $ok && $i < $qty; $i++) {
                mysqli_stmt_bind_param($tkStmt, 'ssdiiii', $date, $type, $each, $cid, $staff, $prmId, $pid);
                $ok = mysqli_stmt_execute($tkStmt);
            }
            mysqli_stmt_close($tkStmt);

            if (!$ok) {
                mysqli_rollback($dbc);
                oops('The sale could not be saved. Please try again.');
            }
            mysqli_commit($dbc);
            header('Location: ticketprint.php?pay=' . $pid);
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($dbc);
            oops('The sale could not be saved. Please try again.');
        }
    }

    $types = mysqli_fetch_all(mysqli_query($dbc, 'SELECT TYP_NAME, TYP_PRICE FROM ticket_type ORDER BY TYP_ID'), MYSQLI_ASSOC);
    $proms = array();
    $prRes = mysqli_query($dbc, "SELECT PRM_CODE, PRM_DISCOUNT_PCENT FROM promotion WHERE $live");
    if ($prRes) {
        foreach (mysqli_fetch_all($prRes, MYSQLI_NUM) as $x) {
            $proms[strtolower($x[0])] = (float)$x[1];
        }
    }
    $prices = array();
    foreach ($types as $x) {
        $prices[$x['TYP_NAME']] = (float)$x['TYP_PRICE'];
    }

    staffTop('Sell ticket', 'Walk-in sale at counter', '', $dbc);
?>
<form method="post" id="sf">
<?=csrfField();?>
<div class="sale">
<div><label for="fname">Customer name</label><input id="fname" name="fname" required>
<label for="ftype">Ticket type</label><select id="ftype" name="ftype" required><option value=""></option><?php foreach ($types as $x) { print '<option>' . h($x['TYP_NAME']) . '</option>'; } ?></select>
<label for="fcode">Promo code</label><input id="fcode" name="fcode" autocomplete="off">
<small>*For Malaysian ticket type, please check customer’s IC</small></div>
<div><label for="fdate">Visit date</label><input id="fdate" type="date" name="fdate" min="<?=date('Y-m-d');?>" required>
<label for="fqty">Quantity</label><input id="fqty" type="number" name="fqty" min="1" max="20" required>
<label for="fpay">Payment method</label><select id="fpay" name="fpay" required><option value=""></option><?php foreach ($methods as $m) { print '<option>' . h($m) . '</option>'; } ?></select></div>
</div>
<div class="sum"><div class="r h">Order summary</div><div class="r"><span>Subtotal</span><span id="s1">RM0.00</span></div><div class="r"><span>Promo discount</span><span id="s2">-RM0.00</span></div>
<div class="r t"><span>TOTAL</span><span id="s3">RM0.00</span></div>
<button>Confirm and print ticket</button><button type="button" class="clr" onclick="sf.reset();setTimeout(calc,0)">Clear</button></div>
</form>
<script>
var P = <?=json_encode($prices);?>, D = <?=json_encode($proms);?>;
function rm(x) { return 'RM' + x.toFixed(2); }
function calc() {
    var p = P[ftype.value] || 0, q = parseInt(fqty.value, 10) || 0, d = D[fcode.value.trim().toLowerCase()] || 0;
    var each = Math.round(p * (1 - d / 100) * 100) / 100, sub = p * q, tot = each * q;
    s1.textContent = rm(sub); s2.textContent = '-' + rm(sub - tot); s3.textContent = rm(tot);
}
['ftype', 'fqty', 'fcode'].forEach(function (i) { document.getElementById(i).addEventListener('input', calc); });
</script>
</div></body></html>