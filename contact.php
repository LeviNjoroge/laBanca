<?php
require "api.php";
$user = require_login();
if (isset($_POST['submit_comment'])) {
    $result = submitReview($user['username'], $user['phone_number'], $user['email_address'], post('message'));
    flash($result['message'], $result['ok']);
    redirect('contact.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LaBanca: Contact Us</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="shortcut icon" href="images/icon.png" type="image/png">
</head>
<body>
    <?php include "components/header.php"; ?>
    <div class="content">
        <?php show_flash() ?>
        <h2 style="font-size: 2rem;">Contact Us</h2>
        <form action="" method="post">
            <?php echo csrf_field() ?>
            <div class="contact-form">
            <label for="message">Leave a review, comment, or query:</label> <br>
            <textarea name="message" id="message" placeholder="Write your message here..." maxlength="499" required></textarea> <br>
            <input type="submit" value="Submit" name="submit_comment" class="submit-comment" > <br>
        </div>
        </form>
        <div class="display_contacts">
            <h3>or reach us via...</h3>
            <p>Phone: <a href="tel:+254712345678" style="color: black; text-decoration: none;">+254712345678</a></p>
            <p>Email: <a href="mailto:support@labanca.com" style="color: black; text-decoration: none;">support@labanca.com</a></p>
            <p>Address: 123 Main Street, Rome, Italy</p>
        </div>
    </div>

    <?php include "components/footer.php"; ?>
</body>
</html>
