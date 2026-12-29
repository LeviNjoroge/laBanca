<?php
// to let users change their personal details or even delete their account
require "api.php";
require "components/profile_actions.php";
$user = require_login();
if ($user["is_admin"]) {
    redirect("admin/admin_profile.php");
}
handle_profile_post($user, "profile.php", true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LaBanca: Profile</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="shortcut icon" href="images/icon.png" type="image/png">
    <style>
        .profile_details input{
            width:auto;
        }
        </style>
</head>
<body>
    <?php include "components/header.php"; ?>
    <div class="content">
        <h2 style="font-size: 2rem;">Profile</h2>
        <?php show_flash() ?>
    <!--Change details-->
    <?php show_profile_form($user) ?>

<!--Delete account-->
    <form action="" method="post" onsubmit="return confirm('Delete your account and its balance? This cannot be undone.')"><?php echo csrf_field() ?><input type="submit" value="Delete Account!" name="delete_account" class="logout"></form><hr>

<!--Logout button-->
    <form action="" method="post"><?php echo csrf_field() ?><input type="submit" value="logout!" name="logout" class="logout"></form><hr>

    </div>
    <?php include "components/footer.php"; ?>
</body>
</html>
