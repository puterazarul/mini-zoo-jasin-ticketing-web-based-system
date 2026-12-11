<?php
    include 'staffcommon.php';
    requireStaff('cashier');
    $dbc   = staffDB();
    $stfId = (int)$_SESSION['STF_ID'];

    $stmt = mysqli_prepare(
        $dbc,
        "SELECT p.PAY_TIME, t.TIC_ID, t.TIC_TYPE, p.PAY_METHOD, t.TIC_PRICE
         FROM ticket t
         JOIN payment p ON t.PAY_ID = p.PAY_ID
         WHERE t.STF_ID = ? AND p.PAY_DATE = CURDATE() AND t.TIC_STATUS <> 'Cancelled'
         ORDER BY p.PAY_TIME DESC, t.TIC_ID DESC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $stfId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $r   = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : array();
    mysqli_stmt_close($stmt);

    staffTop('Recent sales', 'Recent ticket sale record', '', $dbc);
    $sum = 0.0;
    print '<div class="card tb"><table><tr><th>Time</th><th>Ticket ID</th><th>Type</th><th>Payment Method</th><th class="n">Amount</th></tr>';
    foreach ($r as $x) {
        $sum += (float)$x['TIC_PRICE'];
        print '<tr><td>' . ($x['PAY_TIME'] ? h(date('g:i A', strtotime($x['PAY_TIME']))) : '-') . '</td><td>' . h(fid('TIC', $x['TIC_ID'])) . '</td><td>' . h($x['TIC_TYPE']) . '</td><td>' . h($x['PAY_METHOD']) . '</td><td class="n">RM' . number_format((float)$x['TIC_PRICE'], 2) . '</td></tr>';
    }
    print '<tr class="tot"><td>TOTAL TODAY</td><td></td><td></td><td></td><td class="n">RM' . number_format($sum, 2) . '</td></tr></table></div>';
?>
</div></body></html>