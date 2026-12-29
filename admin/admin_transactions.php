<?php
define("LB_ROOT", "../");
require "../api.php";
$user = require_admin();
$transactions = db_all("SELECT * FROM transactions ORDER BY time DESC, transaction_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>laBanca Transactions</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="shortcut icon" href="../images/icon.png" type="image/png">
</head>
<body>
    <?php include "admin_header.php"; ?>
    <div class="content">
        <h1>Transactions</h1>
        <div class="table_wrap">
            <table class="show_records">
            <thead>
                <tr><th colspan="4" style="text-align:center">RECENT TRANSACTIONS</th></tr>
                <tr>
                <th>Transaction ID</th>
                <th>Time</th>
                <th>User</th>
                <th>Transaction</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $row) { ?>
                    <tr>
                    <td data-label="Transaction ID">TX_<?php echo e($row['transaction_id']) ?></td>
                    <td data-label="Time"><?php echo e($row['time']) ?></td>
                    <td data-label="User"><?php echo e($row['user_id']) ?></td>
                    <td data-label="Transaction"><?php echo e($row['message']) ?></td>
                    </tr>
                <?php } ?>
                <?php if (!$transactions) { ?>
                    <tr><td colspan="4">No transactions yet.</td></tr>
                <?php } ?>
            </tbody>
            </table>
        </div>
    </div>
    <?php include "../components/footer.php"; ?>
</body>
</html>
