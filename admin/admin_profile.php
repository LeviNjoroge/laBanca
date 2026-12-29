<?php
// to let the admin change their own details
define("LB_ROOT", "../");
require "../api.php";
require "../components/profile_actions.php";
$user = require_admin();
handle_profile_post($user, "admin_profile.php", false);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LaBanca: Profile</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="shortcut icon" href="../images/icon.png" type="image/png">
    <style>
        .profile_details input{
            width:auto;
        }
        </style>
</head>
<body>
    <?php include "admin_header.php"; ?>
    <div class="content">
        <h2 style="font-size: 2rem;">Profile</h2>
        <?php show_flash() ?>
    <!--Change details-->
    <?php show_profile_form($user) ?>

<!--Logout button-->
    <form action="" method="post"><?php echo csrf_field() ?><input type="submit" value="logout!" name="logout" class="logout"></form><hr>

    </div>
    <?php include "../components/footer.php"; ?>
</body>
</html>
