<?php
    include 'functions.php'; requireAdmin();
    header("Location: frmstaff.php?id=".urlencode($_SESSION['STF_ID']));
?>
