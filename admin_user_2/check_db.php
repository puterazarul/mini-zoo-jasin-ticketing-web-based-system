<?php
    // Read-only connection checker (changes nothing). Works from this computer only (localhost). Delete this file when everything works.
    if (!in_array($_SERVER['REMOTE_ADDR'], array('127.0.0.1', '::1'))) { die('Only available on localhost.'); }
    include 'functions.php';
    $msg = '';
    $dbc = connectDB();
    print '<html><head><title>Database check</title><link rel="stylesheet" href="style.css"></head><body><div style="max-width:700px;margin:20px auto">';
    print '<h2>Database check</h2><p>&#10004; Connected to MySQL database <b>Jasin_Mini_Zoo_Database</b></p>';
    print '<h3>Tables</h3><ul>';
    foreach (array('staff','customer','promotion','payment','ticket','entry_log') as $t)
    {
        $r = mysqli_query($dbc, "select count(*) from $t");
        print '<li>'.$t.': '.($r ? mysqli_fetch_row($r)[0].' rows' : '<b style="color:red">MISSING</b>').'</li>';
    }
    print '</ul>';
    $c = mysqli_query($dbc, "show columns from staff like 'STF_PASS'");
    if ($c) { $c = mysqli_fetch_assoc($c); print '<p>STF_PASS column type: <b>'.h($c['Type']).'</b>'.(preg_match('/\((\d+)\)/', $c['Type'], $m) && $m[1] < 64 ? ' <b style="color:red">too short! must be at least 64 (run: ALTER TABLE staff MODIFY STF_PASS VARCHAR(64);)</b>' : '').'</p>'; }
    print '<h3>Admin accounts (the only ones that can log in)</h3><table border="1" cellpadding="6"><tr><th>ID</th><th>Name</th><th>Role</th><th>Password format</th></tr>';
    $r = mysqli_query($dbc, "select * from staff order by STF_ID");
    while ($r && $x = mysqli_fetch_assoc($r))
    {
        $p = trim($x['STF_PASS']); $f = strlen($p) == 64 ? 'SHA-256 (OK)' : ($p === '' ? 'EMPTY' : (strlen($p) == 32 ? 'md5 (accepted, not changed)' : 'plain text (accepted, not changed)'));
        print '<tr><td>'.h($x['STF_ID']).'</td><td>'.h($x['STF_NAME']).'</td><td>'.h($x['STF_ROLE']).'</td><td>'.$f.'</td></tr>';
    }
    print '</table>';
    print '<p><a href="frmlogin.php">Go to login page</a></p></div></body></html>';
?>
