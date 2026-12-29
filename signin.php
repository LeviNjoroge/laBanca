<?php

// sign in page
require "api.php";

if (isset($_POST["signin"])) {
    $username = post("username");
    $password = post_password("password");

    $matches = db_all("SELECT * FROM users WHERE username = ? OR email_address = ? LIMIT 2", [$username, $username]);
    $user = count($matches) === 1 ? $matches[0] : null;

    // check a password even for an unknown user, so the response time gives nothing away
    $stored_hash = $user ? $user["password"] : password_hash("no such user", PASSWORD_DEFAULT);

    if (password_verify($password, $stored_hash) && $user) {
        check_schema($user);
        if (password_needs_rehash($user["password"], PASSWORD_DEFAULT) && strlen($password) <= 72) {
            $user["password"] = password_hash($password, PASSWORD_DEFAULT);
            db_run("UPDATE users SET password = ? WHERE id = ?", [$user["password"], $user["id"]]);
        }
        start_user_session($user); // only now is anyone signed in
        redirect($user["is_admin"] ? "admin/admin.php" : "index.php");
    }
    $error = "Incorrect username or password!";
}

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
    <div class="form-container">
        <?php show_flash() ?>
        <h1>Welcome Back to LaBanca</h1>
        <h2>Signin Form</h2>
        <form action="" method="post">
            <?php echo csrf_field() ?>
            <label for="username">Username / Email:</label>
            <input type="text" name="username" id="username" placeholder="joe_doe" autocomplete="username" required> <br>

            <label for="password">Password:</label>
            <input type="password" name="password" id="password" placeholder="********" autocomplete="current-password" required> <br>

            <input type="submit" value="Sign In" name="signin" id="submit"> Don't have an account? <a href="signup.php">Register here</a>!  <br>
            <br>
            
            <p id="error" role="alert"><?php echo e($error ?? "") ?></p>
        </form>
    </div>
</body>
</html>
