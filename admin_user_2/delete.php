<?php
    include 'functions.php'; requireAdmin(); $dbc = connectDB();
    $map = array(
        'staff'      => array('staff', 'STF_ID', 'liststaff.php'),
        'customer'   => array('customer', 'CUS_ID', 'listcustomer.php'),
        'tickettype' => array('ticket_type', 'TYP_ID', 'ticketpromo.php'),
        'promotion'  => array('promotion', 'PRM_ID', 'ticketpromo.php'));

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['type'], $map[$_POST['type']])) { die('Invalid request.'); }
    list($table, $key, $go) = $map[$_POST['type']];
    if (!csrfVerify()) { done(false, '', $go); }

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0 || ($table === 'staff' && $id === (int)$_SESSION['STF_ID'])) { done(false, '', $go); }

    $stmt = mysqli_prepare($dbc, "DELETE FROM $table WHERE $key = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    done($ok, 'Record removed.', $go);
?>