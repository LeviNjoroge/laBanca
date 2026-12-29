<?php
define("LB_ROOT", "../");
require "../api.php";
$user = require_admin();
$users = db_all("SELECT * FROM users WHERE is_admin = 0 ORDER BY id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LaBanca</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="shortcut icon" href="../images/icon.png" type="image/png">
</head>
<body>
    <?php include "admin_header.php"; ?>
    <div class="content">
        <?php show_flash() ?>
        <h1>Hi ADMIN!</h1>
        <p>
            Welcome to the admin panel. <br>
            Here, you can manage all your users' accounts, transactions and reviews left by them. <br>
            You can also manage your own account. <br>
            Below, you can view the users registered in LaBanca.
        </p>
        <?php include "users_table.php"; ?>
        <p><a href="admin_users.php#reset">Reset a user's password</a></p>
    </div>
    <?php include "../components/footer.php"; ?>
</body>
</html>
