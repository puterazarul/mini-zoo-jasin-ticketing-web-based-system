<?php
    include 'staffcommon.php';
    requireStaff('gatekeeper');
    $dbc = staffDB();
    $r   = scans($dbc, 10);
    $in  = todayEnteredCount($dbc);

    staffTop('Scan ticket', 'Scan the visitor’s QR code or type the ticket ID', '', $dbc);
    print '<a class="big" href="scanner.php">CHECK TICKET</a><h2 class="title">Recent scans</h2><p class="sub">Recent ticket scan record</p>
    <div class="card tb"><table><tr><th>Time</th><th>Ticket ID</th><th>Type</th><th>Result</th></tr>';
    foreach ($r as $x) {
        print '<tr><td>' . h(date('g:i A', strtotime($x['ENT_DATETIME']))) . '</td><td>' . h(fid('TIC', $x['TIC_ID'])) . '</td><td>' . h($x['TIC_TYPE']) . '</td><td>' . ($x['ENT_STATUS'] === 'Entered' ? 'Valid' : 'Invalid') . '</td></tr>';
    }
    print '<tr class="tot"><td>TOTAL ENTERED TODAY</td><td></td><td></td><td>' . $in . '</td></tr></table></div>';
?>
</div></body></html>