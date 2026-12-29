<?php
// Brings an existing LaBanca database to layout version 2 without losing data.
//   php tools/upgrade.php           shows what would change, changes nothing
//   php tools/upgrade.php --apply   makes the changes (back up the database first)
// It is safe to run again: finished steps are skipped.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../components/bootstrap.php';
$apply = in_array('--apply', $argv, true);

function column($table, $name)
{
    return db_row('SELECT COLUMN_TYPE AS type FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $name]);
}

function has_index($table, $name)
{
    return (bool)db_row('SELECT 1 AS found FROM information_schema.STATISTICS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?', [$table, $name]);
}

function step($text, $sql = null)
{
    global $apply, $conn;
    echo ($apply ? '  - ' : '  - would: ') . $text . "\n";
    if ($apply && $sql) {
        $conn->query($sql);
    }
}

// older pages stored text such as O'Brien as O&#39;Brien; turn it back into plain text
function plain_text($text)
{
    return $text === null ? null : preg_replace_callback('/&#(34|38|39|60|62);/', fn($m) => chr((int)$m[1]), $text);
}

foreach (['users', 'transactions', 'reviews'] as $table) {
    if (!db_row('SELECT 1 AS found FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table])) {
        exit("The table `$table` is missing. For a new database, import labanca.sql instead.\n");
    }
}
echo $apply ? "Upgrading the database...\n" : "Preview only. Back up the database, then run again with --apply.\n";

// 1. new columns and wider ones; nothing here can lose data
foreach (['is_admin', 'must_change_password'] as $name) {
    if (!column('users', $name)) {
        step("add users.$name", "ALTER TABLE users ADD `$name` tinyint NOT NULL DEFAULT 0");
    }
}
$wider = [
    ['users', 'email_address', 100, 'DEFAULT NULL'], ['users', 'phone_number', 16, 'DEFAULT NULL'],
    ['reviews', 'username', 26, 'NOT NULL'], ['reviews', 'email_address', 100, "NOT NULL DEFAULT 'N/A'"],
    ['reviews', 'telephone', 16, "NOT NULL DEFAULT 'N/A'"],
];
foreach ($wider as list($table, $name, $size, $rest)) {
    if ((int)preg_replace('/\D/', '', column($table, $name)['type']) < $size) {
        step("widen $table.$name to $size characters", "ALTER TABLE `$table` MODIFY `$name` varchar($size) $rest");
    }
}
if (!has_index('transactions', 'user_id')) {
    step('index transactions by user', 'ALTER TABLE transactions ADD KEY `user_id` (`user_id`)');
}
if (!has_index('reviews', 'PRIMARY')) {
    step('give reviews a primary key', 'ALTER TABLE reviews ADD PRIMARY KEY (`id`)');
}
if (!db_row("SELECT 1 AS found FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'schema_info'")) {
    step('add the schema_info table', 'CREATE TABLE schema_info (`version` int NOT NULL) ENGINE=InnoDB');
    $version = 0;
} else {
    $version = (int)(db_row('SELECT MAX(version) AS version FROM schema_info')['version'] ?? 0);
}

// 2. clean the data once, all or nothing
if ($version < 2) {
    $conn->begin_transaction();
    foreach (db_all('SELECT * FROM users ORDER BY id FOR UPDATE') as $user) {
        $new = [];
        foreach (['first_name', 'last_name', 'surname', 'username', 'phone_number'] as $name) {
            if (plain_text($user[$name]) !== $user[$name]) {
                $new[$name] = plain_text($user[$name]);
            }
        }
        if ($user['email_address'] === '') {
            $new['email_address'] = null;
        }
        if ($new) {
            step("user {$user['id']}: store " . implode(', ', array_keys($new)) . ' as plain text');
        }
        if (!password_get_info($user['password'])['algo']) {
            // never stored as a hash: replace it with a hash of the same password
            $new['password'] = password_hash($user['password'], PASSWORD_DEFAULT);
            step("user {$user['id']}: hash a password that was stored as plain text");
        }
        if (password_verify('0000', $new['password'] ?? $user['password'])) {
            // the old admin reset gave everybody this password, so it no longer protects the account
            $new['password'] = password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT);
            $new['must_change_password'] = 1;
            step("user {$user['id']}: LOCK, the password was the old fixed reset value; give a new one in the admin panel (for an administrator: tools/make_admin.php)");
        }
        if ($user['username'] === 'admin') {
            $new['is_admin'] = 1;
            step("user {$user['id']}: make \"admin\" an administrator, as before (check that this account is yours)");
        }
        if ($apply && $new) {
            $columns = implode(', ', array_map(fn($name) => "$name = ?", array_keys($new)));
            db_run("UPDATE users SET $columns WHERE id = ?", [...array_values($new), (int)$user['id']]);
        }
    }
    foreach (db_all('SELECT id, username, message FROM reviews FOR UPDATE') as $review) {
        if (plain_text($review['message']) !== $review['message'] || plain_text($review['username']) !== $review['username']) {
            step("review {$review['id']}: store as plain text");
            if ($apply) {
                db_run('UPDATE reviews SET username = ?, message = ? WHERE id = ?',
                    [plain_text($review['username']), plain_text($review['message']), (int)$review['id']]);
            }
        }
    }
    if ($apply) {
        db_run('INSERT INTO schema_info(version) VALUES (2)');
    }
    $conn->commit();
}

// 3. rules that need clean data; a problem is reported, never "fixed" by guessing
$todo = 0;
if (!has_index('users', 'email_address')) {
    $same = db_all("SELECT GROUP_CONCAT(id ORDER BY id) AS ids FROM users WHERE email_address <> '' GROUP BY email_address HAVING COUNT(*) > 1");
    foreach ($same as $row) {
        echo "  ! users {$row['ids']} share one email address. Correct this, then run the upgrade again.\n";
        $todo++;
    }
    if (!$same) {
        step('allow each email address only once', 'ALTER TABLE users ADD UNIQUE KEY `email_address` (`email_address`)');
    }
}
$definition = $conn->query('SHOW CREATE TABLE users')->fetch_row()[1];
if (strpos($definition, 'balance_not_negative') === false) {
    $negative = db_all('SELECT id, balance FROM users WHERE balance < 0');
    foreach ($negative as $row) {
        echo "  ! user {$row['id']} has a negative balance ({$row['balance']}). Decide what it should be, then run the upgrade again.\n";
        $todo++;
    }
    if (!$negative) {
        step('make the database refuse negative balances', 'ALTER TABLE users ADD CONSTRAINT `balance_not_negative` CHECK (`balance` >= 0)');
    }
}
if ($todo) {
    echo "$todo thing(s) need your decision; see the lines marked with !\n";
    exit(2);
}
echo $apply ? "Finished.\n" : "End of preview.\n";
