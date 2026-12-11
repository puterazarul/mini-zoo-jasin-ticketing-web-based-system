<?php
    include 'functions.php'; requireAdmin(); $dbc = connectDB();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kind']))
    {
        if (!csrfVerify()) { done(false, '', 'ticketpromo.php'); }

        $id   = (int)($_POST['pid'] ?? 0);
        $name = trim((string)($_POST['fname'] ?? ''));
        $desc = trim((string)($_POST['fdesc'] ?? ''));
        if ($name === '') { done(false, '', 'ticketpromo.php'); }

        if ($_POST['kind'] === 'ticket')
        {
            $price = (float)($_POST['fprice'] ?? -1);
            if ($price < 0) { done(false, '', 'ticketpromo.php'); }

            if ($id > 0)
            {
                $oldStmt = mysqli_prepare($dbc, 'SELECT TYP_NAME FROM ticket_type WHERE TYP_ID = ? LIMIT 1');
                mysqli_stmt_bind_param($oldStmt, 'i', $id);
                mysqli_stmt_execute($oldStmt);
                $oldRes = mysqli_stmt_get_result($oldStmt);
                $oldRow = $oldRes ? mysqli_fetch_assoc($oldRes) : null;
                mysqli_stmt_close($oldStmt);
                $oldName = $oldRow ? (string)$oldRow['TYP_NAME'] : '';

                $up = mysqli_prepare($dbc, 'UPDATE ticket_type SET TYP_NAME = ?, TYP_DESC = ?, TYP_PRICE = ? WHERE TYP_ID = ?');
                mysqli_stmt_bind_param($up, 'ssdi', $name, $desc, $price, $id);
                $ok = mysqli_stmt_execute($up);
                mysqli_stmt_close($up);

                if ($ok && $oldName !== '' && $oldName !== $name)
                {
                    $sync = mysqli_prepare($dbc, 'UPDATE ticket SET TIC_TYPE = ? WHERE TIC_TYPE = ?');
                    mysqli_stmt_bind_param($sync, 'ss', $name, $oldName);
                    mysqli_stmt_execute($sync);
                    mysqli_stmt_close($sync);
                }
            }
            else
            {
                $ins = mysqli_prepare($dbc, 'INSERT INTO ticket_type (TYP_NAME, TYP_DESC, TYP_PRICE) VALUES (?, ?, ?)');
                mysqli_stmt_bind_param($ins, 'ssd', $name, $desc, $price);
                $ok = mysqli_stmt_execute($ins);
                mysqli_stmt_close($ins);
            }
        }
        else
        {
            $code  = strtoupper(trim((string)($_POST['fcode'] ?? '')));
            $disc  = (float)($_POST['fdisc'] ?? 0);
            $start = trim((string)($_POST['fstart'] ?? ''));
            $end   = trim((string)($_POST['fend'] ?? ''));
            $sVal  = ($start !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) ? $start : null;
            $eVal  = ($end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) ? $end : null;

            if ($disc <= 0 || $disc > 100 || ($sVal !== null && $eVal !== null && $sVal > $eVal))
            {
                done(false, '', 'ticketpromo.php');
            }

            if ($id > 0)
            {
                // Keep newcomer voucher code locked so the customer newcomer voucher never changes code
                $ncStmt = mysqli_prepare($dbc, 'SELECT PRM_CODE, PRM_IS_NEWCOMER FROM promotion WHERE PRM_ID = ? LIMIT 1');
                mysqli_stmt_bind_param($ncStmt, 'i', $id);
                mysqli_stmt_execute($ncStmt);
                $ncRes = mysqli_stmt_get_result($ncStmt);
                $ncRow = $ncRes ? mysqli_fetch_assoc($ncRes) : null;
                mysqli_stmt_close($ncStmt);

                if (!$ncRow) { done(false, '', 'ticketpromo.php'); }
                if (!empty($ncRow['PRM_IS_NEWCOMER'])) { $code = (string)$ncRow['PRM_CODE']; }
                if ($code === '') { done(false, '', 'ticketpromo.php'); }

                $up = mysqli_prepare(
                    $dbc,
                    'UPDATE promotion SET PRM_NAME = ?, PRM_DESC = ?, PRM_CODE = ?, PRM_DISCOUNT_PCENT = ?, PRM_START_DATE = ?, PRM_END_DATE = ? WHERE PRM_ID = ?'
                );
                mysqli_stmt_bind_param($up, 'sssdssi', $name, $desc, $code, $disc, $sVal, $eVal, $id);
                $ok = mysqli_stmt_execute($up);
                mysqli_stmt_close($up);
            }
            else
            {
                if ($code === '') { done(false, '', 'ticketpromo.php'); }
                $ins = mysqli_prepare(
                    $dbc,
                    'INSERT INTO promotion (PRM_NAME, PRM_DESC, PRM_CODE, PRM_DISCOUNT_PCENT, PRM_START_DATE, PRM_END_DATE) VALUES (?, ?, ?, ?, ?, ?)'
                );
                mysqli_stmt_bind_param($ins, 'sssdss', $name, $desc, $code, $disc, $sVal, $eVal);
                $ok = mysqli_stmt_execute($ins);
                mysqli_stmt_close($ins);
            }
        }
        done($ok, 'Saved.', 'ticketpromo.php');
    }

    pageTop('Ticket And Promotion Management', '', true, $dbc);
    $types = mysqli_fetch_all(mysqli_query($dbc, 'SELECT * FROM ticket_type ORDER BY TYP_ID'), MYSQLI_ASSOC);
    $proms = mysqli_fetch_all(mysqli_query($dbc, 'SELECT * FROM promotion ORDER BY PRM_ID'), MYSQLI_ASSOC);
    function dt($d) { if (!$d) { return '-'; } $t = strtotime($d); return date('Y', $t) == date('Y') ? date('j M', $t) : date('j M Y', $t); }

    print '<div class="tp"><div class="tcol"><h3 class="sec">Ticket ('.count($types).')</h3>';
    foreach ($types as $x)
    {
        $j = array('id'=>(int)$x['TYP_ID'], 'name'=>$x['TYP_NAME'], 'desc'=>$x['TYP_DESC'], 'price'=>$x['TYP_PRICE']);
        print '<div class="tcard"><div class="gr"><b class="tn">'.h($x['TYP_NAME']).'</b><small>'.h($x['TYP_DESC']).'</small></div><span class="pr">Price : RM'.number_format((float)$x['TYP_PRICE'], 2).'</span>
        <span class="pe"><button type="button" class="ico" aria-label="Edit ticket" data-j="'.h(json_encode($j)).'" onclick="openT(this)">'.icon('pen', 20).'</button></span>
        <span class="tr">'.delButton('tickettype', $x['TYP_ID'], true).'</span></div>';
    }
    print '<button type="button" class="plus" aria-label="Add ticket" onclick="openT()">+</button></div>
    <div class="pcol"><h3 class="sec r">Promotions &amp; Vouchers ('.count($proms).')</h3>';
    foreach ($proms as $p)
    {
        $isNewcomer = !empty($p['PRM_IS_NEWCOMER']) ? 1 : 0;
        $j = array(
            'id'       => (int)$p['PRM_ID'],
            'name'     => $p['PRM_NAME'],
            'desc'     => $p['PRM_DESC'],
            'code'     => $p['PRM_CODE'],
            'disc'     => $p['PRM_DISCOUNT_PCENT'] + 0,
            'start'    => $p['PRM_START_DATE'],
            'end'      => $p['PRM_END_DATE'],
            'newcomer' => $isNewcomer,
        );
        $badge = $isNewcomer ? '<br><small style="color:#4a7294;font-weight:700">Newcomer ad voucher (code locked)</small>' : '';
        print '<div class="tcard"><div class="gr"><b class="tn">'.h($p['PRM_NAME']).'</b><small>'.h($p['PRM_DESC']).'</small>'.$badge.'</div>
        <div class="info">Code: '.h($p['PRM_CODE']).'<br>Discount (%): '.h($p['PRM_DISCOUNT_PCENT'] + 0).'<br>Start date: '.h(dt($p['PRM_START_DATE'])).'<br>End date: '.h(dt($p['PRM_END_DATE'])).'</div>
        <span class="pe"><button type="button" class="ico" aria-label="Edit promotion" data-j="'.h(json_encode($j)).'" onclick="openP(this)">'.icon('pen', 20).'</button></span>
        <span class="tr">'.delButton('promotion', $p['PRM_ID'], true).'</span></div>';
    }
    print '<button type="button" class="plus" aria-label="Add promotion" onclick="openP()">+</button></div></div></div>';
?>
<dialog id="tbox"><form method="post" id="tf" class="fm"><?=csrfField();?><input type="hidden" name="kind" value="ticket"><input type="hidden" name="pid">
<b class="rt" style="color:#4a7294">Ticket</b>
<label>Name<input name="fname" required></label><label>Description<input name="fdesc"></label><label>Price (RM)<input type="number" name="fprice" min="0" step="0.01" required></label>
<button>Save</button><button type="button" class="grey" onclick="tbox.close()">Cancel</button></form></dialog>
<dialog id="pbox"><form method="post" id="pf" class="fm"><?=csrfField();?><input type="hidden" name="kind" value="promo"><input type="hidden" name="pid">
<b class="rt" style="color:#4a7294">Promotion or voucher</b>
<label>Name<input name="fname" required></label><label>Description<input name="fdesc"></label>
<label>Code<input name="fcode" required><small id="ncNote" style="display:none;color:#4a7294;margin-top:4px">Newcomer voucher code stays unchanged. Edit the discount % or delete to hide the customer ad.</small></label>
<label>Discount (%)<input type="number" name="fdisc" min="1" max="100" step="0.01" required></label><label>Start date (optional)<input type="date" name="fstart"></label><label>End date (optional)<input type="date" name="fend"></label>
<button>Save</button><button type="button" class="grey" onclick="pbox.close()">Cancel</button></form></dialog>
<script>
function fill(f, d) { for (var k in d) { if (f.elements[k]) { f.elements[k].value = d[k] === null ? '' : d[k]; } } }
function openT(b) { fill(tf, b ? (d => ({pid:d.id, fname:d.name, fdesc:d.desc, fprice:d.price}))(JSON.parse(b.dataset.j)) : {pid:0, fname:'', fdesc:'', fprice:''}); tbox.showModal(); }
function openP(b) {
    var d = b ? JSON.parse(b.dataset.j) : {id:0, name:'', desc:'', code:'', disc:'', start:'', end:'', newcomer:0};
    fill(pf, {pid:d.id, fname:d.name, fdesc:d.desc, fcode:d.code, fdisc:d.disc, fstart:d.start, fend:d.end});
    var locked = !!d.newcomer;
    pf.elements.fcode.readOnly = locked;
    pf.elements.fcode.style.background = locked ? '#f1f5f9' : '';
    document.getElementById('ncNote').style.display = locked ? 'block' : 'none';
    pbox.showModal();
}
</script></body></html>