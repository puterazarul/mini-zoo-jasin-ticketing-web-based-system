<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="login">
    <i></i>
    <form method="post" action="loginprocess.php">
        <h2 align="center">Login</h2>
        ADMIN/STAFF ID<input name="fuserid" required>
        PASSWORD<input type="password" name="fpassword" required>
        <?php if (isset($_GET['err'])) { print '<p class="error">INVALID ID/PASSWORD</p>'; } ?>
        <div class="login-actions">
            <button type="submit">Log in</button>
           <a href="../customer/index.php" class="btn-return">Return to Customer Main Page</a>
        </div>
    </form>
    <i></i>
</div>
</body>
</html>