<?php
define("LB_ROOT", "../");
require "../api.php";
$user = require_admin();

if (isset($_POST['reset_password'])) {
    // usernames always contain a letter, so digits alone mean a user ID
    $wanted = post('user');
    $column = ctype_digit($wanted) ? 'id' : 'username';
    $target = db_row("SELECT id, username FROM users WHERE $column = ? AND is_admin = 0", [$wanted]);
    if (!password_verify(post_password('admin_password'), $user['password'])) {
        flash('Your admin password is incorrect. Nothing was changed.', false);
    } elseif (!$target) {
        flash('User not found. Nothing was changed.', false);
    } else {
        $temporary = temporary_password();
        db_run(
            'UPDATE users SET password = ?, must_change_password = 1 WHERE id = ?',
            [password_hash($temporary, PASSWORD_DEFAULT), $target['id']]
        );
        flash("Temporary password for {$target['username']}: $temporary\nIt is shown only once. Give it to the user in person.");
    }
    redirect('admin_users.php');
}

$search = trim(is_string($_GET['search'] ?? '') ? $_GET['search'] ?? '' : '');
if ($search === '') {
    $users = db_all('SELECT * FROM users WHERE is_admin = 0 ORDER BY id');
} else {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $users = db_all(
        "SELECT * FROM users WHERE is_admin = 0
         AND (id = ? OR username LIKE ? OR CONCAT_WS(' ', first_name, last_name, surname) LIKE ?) ORDER BY id",
        [ctype_digit($search) ? $search : '0', $like, $like]
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>laBanca Users</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="shortcut icon" href="../images/icon.png" type="image/png">
</head>
<body>
    <?php include "admin_header.php"; ?>
    <div class="content">
        <h1>Users</h1>
        <?php show_flash() ?>
        <form action="" method="get" class="search">
            <label for="search">Find by user ID, username or name:</label>
            <input type="search" name="search" id="search" value="<?php echo e($search) ?>">
            <input type="submit" value="Search" class="submit-search">
        </form>
        <?php include "users_table.php"; ?>
        <div class="reset_user_pass" id="reset">
            <h2>Reset user's password:</h2>
            <p>Only do this when the user has asked for it. They get a random temporary password and must choose a new one when they sign in.</p>
            <form action="" method="post">
                <?php echo csrf_field() ?>
                <label for="user">Enter user_id or username:</label>
                <input type="text" name="user" id="user" required> <br>
                <label for="admin_password">Enter your own admin password:</label>
                <input type="password" name="admin_password" id="admin_password" autocomplete="current-password" required> <br>
                <input type="submit" value="Reset Password" name="reset_password" id="submit">
            </form>
        </div>
    </div>
    <?php include "../components/footer.php"; ?>
</body>
</html>
