<?php
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Confirm - Jasin Mini Zoo</title>
    <style>
        .confirm-wrap { text-align: center; padding: 36px 20px; }
        .confirm-wrap h1 { font-family: 'Oswald', sans-serif; font-size: 42px; color: #45aca3; margin-bottom: 18px; }
        .confirm-wrap p { font-family: 'Oswald', sans-serif; font-size: 20px; color: #111; line-height: 1.5; margin-bottom: 26px; }
    </style>
</head>
<body>
<?php renderTopBar(); ?>
<div class="container">
    <?php renderStepper('CONFIRM'); ?>
    <div class="confirm-wrap">
        <h1>THANK YOU FOR PURCHASING!</h1>
        <p>CHECKOUT YOUR TICKET HERE AND ENJOY YOUR<br>VISIT IN OUR MINI ZOO!</p>
        <a href="purchased_tickets.php" class="pill-btn btn-teal" style="border-radius:10px; padding:10px 36px; font-size:18px;">TICKETS</a>
    </div>
</div>
</body>
</html>