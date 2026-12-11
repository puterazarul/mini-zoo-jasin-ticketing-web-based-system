<?php
    include 'staffcommon.php';
    requireStaff('cashier');
    $dbc   = staffDB();
    $pay   = (int)($_GET['pay'] ?? 0);
    $stfId = (int)$_SESSION['STF_ID'];

    $stmt = mysqli_prepare(
        $dbc,
        'SELECT t.TIC_ID, t.TIC_TYPE, t.TIC_VISIT_DATE, t.TIC_PRICE, c.CUS_NAME
         FROM ticket t
         JOIN customer c ON c.CUS_ID = t.CUS_ID
         WHERE t.PAY_ID = ? AND t.STF_ID = ?
         ORDER BY t.TIC_ID'
    );
    mysqli_stmt_bind_param($stmt, 'ii', $pay, $stfId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $r   = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : array();
    mysqli_stmt_close($stmt);

    if (!$r) {
        header('Location: sellticket.php');
        exit;
    }

    staffTop('Ticket sale', 'Sale saved. The print window opens automatically.', '', $dbc);
    print '<div class="acts noprint"><button class="btn" onclick="window.print()">Print again</button><a class="btn" href="sellticket.php">New sale</a></div>';
    foreach ($r as $x) {
        $c = fid('TIC', $x['TIC_ID']);
        print '<div class="tk"><div class="qr" data-c="' . h($c) . '"></div><div><b>' . h($c) . '</b>' . h($x['TIC_TYPE']) . ' ticket<br>' . h($x['CUS_NAME']) . '<br>Visit date: ' . h(date('j M Y', strtotime($x['TIC_VISIT_DATE']))) . '<br>RM' . number_format((float)$x['TIC_PRICE'], 2) . '</div></div>';
    }
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.querySelectorAll('.qr').forEach(function (e) { new QRCode(e, {text: e.dataset.c, width: 110, height: 110}); });
window.onload = function () { setTimeout(window.print, 400); };
</script>
</div></body></html>