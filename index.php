<?php

/* 
This page will host the following:
    A greeting + the second name of the user
    their current balance
    recent transactons
*/

require "api.php";
$user = require_login();
$transactions = db_all("SELECT * FROM transactions WHERE user_id = ? ORDER BY time DESC, transaction_id DESC LIMIT 25", [(string)$user['id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LaBanca</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="shortcut icon" href="images/icon.png" type="image/png">
</head>
<body>
    <?php include "components/header.php"; ?>
    <div class="content">
        <?php show_flash() ?>
        <h1>Hi <?php echo e($user["first_name"]) ?>!</h1>
        <div class="acc_summary">
            <h3>Here is a summary of your account...</h3>
            <p>Your account number is: <span style="font-size:larger;font-weight: bold;"> USER_<?php echo e($user['id']) ?></span></p>
            <p>
                Your current balance is:  <span style="font-size:larger;font-weight: bold;"><?php echo number_format(check_balance($user['id']),2); ?></span>
            </p>
            <!-- <h3 style="border-bottom: 2px solid gray;">Here are your recent transactions:</h3> -->
             <div class="table_wrap">
                <table class="show_records">
                <thead>
                    <tr>
                        <th colspan="3" style="text-align:center">RECENT TRANSACTIONS</th>
                    </tr>
                    <tr>
                        <th>Transaction ID</th>
                        <th>Time</th>
                        <th>Transaction</th>
                        <!-- <th>Balance</th> -->
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $transaction) { ?>
                        <tr>
                            <td data-label="Transaction ID">TX_<?php echo e($transaction['transaction_id']) ?></td>
                            <td data-label="Time"><?php echo e($transaction['time']) ?></td>
                            <td data-label="Transaction"><?php echo e($transaction['message']) ?></td>
                        </tr>
                    <?php } ?>
                    <?php if (!$transactions) { ?>
                        <tr><td colspan="3">No transactions yet.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
    <?php include "components/footer.php"; ?>
</body>
</html>
