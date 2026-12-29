<?php
define("LB_ROOT", "../");
require "../api.php";
$user = require_admin();
$reviews = db_all("SELECT * FROM reviews ORDER BY time DESC, id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>laBanca Reviews</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="shortcut icon" href="../images/icon.png" type="image/png">
</head>
<body>
    <?php include "admin_header.php"; ?>
    <div class="content">
        <h1>Reviews</h1>
        <div class="table_wrap">
            <table class="show_records" border="1">
            <thead>
                <tr><th colspan="4" style="text-align:center">REVIEWS</th></tr>
                <tr>
                <th>Username</th>
                <th>Email Address</th>
                <th>Telephone Number</th>
                <th>Message</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reviews as $row) { ?>
                    <tr>
                    <td data-label="Username"><?php echo e($row['username']) ?></td>
                    <td data-label="Email Address"><?php echo e($row['email_address']) ?></td>
                    <td data-label="Telephone Number"><?php echo e($row['telephone']) ?></td>
                    <td data-label="Message"><?php echo e($row['message']) ?></td>
                    </tr>
                <?php } ?>
                <?php if (!$reviews) { ?>
                    <tr><td colspan="4">No reviews yet.</td></tr>
                <?php } ?>
            </tbody>
            </table>
        </div>
    </div>
    <?php include "../components/footer.php"; ?>
</body>
</html>
