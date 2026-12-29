<?php
require "api.php";
$user = require_login();

if (isset($_POST['deposit_cash'])) {
    $result = deposit_cash($user['id'], post('deposit'));
} elseif (isset($_POST['withdraw_cash'])) {
    $result = withdraw_cash($user['id'], post('withdraw'));
} elseif (isset($_POST['transfer_cash'])) {
    $result = transfer_cash($user['id'], post('to'), post('transfer'));
}
if (isset($result)) {
    flash($result['message'], $result['ok']);
    redirect('transactions.php'); // refreshing the page cannot repeat the payment
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LaBanca: Money Transfer</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="shortcut icon" href="images/icon.png" type="image/png">
</head>
<body>
    <?php include "components/header.php"; ?>
    <div class="transactions content">
        <h1>Transactions</h1>
        <?php show_flash() ?>
        <p>Your current balance is: <strong><?php echo number_format(check_balance($user["id"]), 2) ?></strong></p>
        <div class="dialog_buttons">
            <button id="deposit_btn" onclick="openDialog('deposit_dialog')">
                <img src="images/deposit.png" alt="Deposit" width="70px" height="70px">
                <h2>Deposit Cash</h2>
                <p>Deposit cash into your account</p>
            </button>
            <button id="withdraw_btn" onclick="openDialog('withdraw_dialog')">
                <img src="images/cash-withdrawal.png" alt="Withdraw" width="70px" height="70px">
                <h2>Withdraw Cash</h2>
                <p>Withdraw cash from your account</p>
            </button>
            <button id="transfer_btn" onclick="openDialog('transfer_dialog')">
                <img src="images/money-transfer.png" alt="Transfer" width="70px" height="70px">
                <h2>Transfer Cash</h2>
                <p>Transfer cash to another user</p>
            </button>
        </div>
        
        <!--Deposit Cash-->
        <dialog id="deposit_dialog">
            <div class="form_wrapper">
                <form action="" method="post" class="transaction-form">
                    <?php echo csrf_field() ?>
                    <h3>Deposit Cash</h3>
                    <label for="deposit">Enter amount to deposit: </label>
                    <input type="number" name="deposit" id="deposit" min="1" step="1" required> <br>
                    <input type="submit" value="Deposit Cash" name="deposit_cash" class="cash">
                    <button onclick="closeDialog()" class="close-btn" type="button">Cancel</button>
                </form>
            </div>
        </dialog>
        <!--Withdraw Cash-->
        <dialog id="withdraw_dialog">
            <div class="form_wrapper">
                <form action="" method="post" class="transaction-form">
                    <?php echo csrf_field() ?>
                    <h3>Withdraw Cash</h3>
                    <label for="withdraw">Enter amount to withdraw: </label>
                    <input type="number" name="withdraw" id="withdraw" min="1" step="1" required> <br>
                    <input type="submit" value="Withdraw Cash" name="withdraw_cash" class="cash">
                    <button onclick="closeDialog()" class="close-btn" type="button">Cancel</button>
                </form>
            </div>
        </dialog>
        <!--Transfer Cash-->
        <dialog id="transfer_dialog">
            <div class="form_wrapper">
                <form action="" method="post" class="transaction-form">
                    <?php echo csrf_field() ?>
                    <h3>Transfer Cash</h3>
                    <label for="to">Enter the recipient's account number (the digits after USER_): </label>
                    <input type="number" name="to" id="to" min="1" step="1" required> <br>
                    <label for="transfer">Enter amount to Transfer: </label>
                    <input type="number" name="transfer" id="transfer" min="1" step="1" required> <br>
                    <input type="submit" value="Transfer Cash" name="transfer_cash" class="cash">
                    <button onclick="closeDialog()" class="close-btn" type="button">Cancel</button>
                </form>
            </div>
        </dialog>
    </div>
    <script>
        function openDialog(dialogId) {
            document.getElementById(dialogId).showModal();
        }
        
        function closeDialog() {
            // Close any open dialog
            document.querySelectorAll("dialog").forEach(dialog => {
                if (dialog.open) {
                    dialog.close();
                }
            });
        }
        
        // Add click-outside-to-close functionality to all dialogs
        document.querySelectorAll("dialog").forEach(dialog => {
            dialog.addEventListener("click", function(e) {
                const wrapper = this.querySelector(".form_wrapper");
                if (wrapper && !wrapper.contains(e.target)) {
                    this.close();
                }
            });
        });
    </script>
    <div class="footnotes" style="font-size: xx-small;">
        images used as icons on this page are from <a href="https://www.flaticon.com/free-icons/">Transaction icons created by Freepik - Flaticon</a>
    </div>
    <?php include "components/footer.php"; ?>
</body>
</html>
