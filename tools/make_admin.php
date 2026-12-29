<?php
// Makes a registered user an administrator.
//   php tools/make_admin.php USERNAME
//   php tools/make_admin.php USERNAME --reset-password   also prints a new temporary password
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../components/bootstrap.php';
$username = $argv[1] ?? '';
$user = db_row('SELECT id FROM users WHERE username = ?', [$username]);
if (!$user) {
    fwrite(STDERR, "User not found. Register on the site first, then run: php tools/make_admin.php USERNAME\n");
    exit(1);
}
db_run('UPDATE users SET is_admin = 1 WHERE id = ?', [$user['id']]);
echo "$username is now an administrator.\n";
if (in_array('--reset-password', $argv, true)) {
    $temporary = temporary_password();
    db_run('UPDATE users SET password = ?, must_change_password = 1 WHERE id = ?',
        [password_hash($temporary, PASSWORD_DEFAULT), $user['id']]);
    echo "Temporary password: $temporary\n";
}
