<?php
    // shows a customer's IC picture to a logged-in admin only (the ic folder is not public)
    include 'functions.php'; requireAdmin(); $dbc = connectDB();
    $f = basename((string)one($dbc, "select CUS_IC_PIC from customer where CUS_ID=".(int)($_GET['id'] ?? 0)));
    $path = __DIR__.'/uploads/ic/'.$f;
    $info = ($f != '' && is_file($path)) ? getimagesize($path) : false;
    if (!$info) { http_response_code(404); die('No IC picture uploaded.'); }
    header('Content-Type: '.$info['mime']);
    readfile($path);
?>
