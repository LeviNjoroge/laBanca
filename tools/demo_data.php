<?php
// Fills an EMPTY database with invented people and payments, for demonstrations.
//   php tools/demo_data.php
// All accounts get one password: LABANCA_DEMO_PASSWORD if you set it, or else a random one that is printed.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../api.php';
if (db_row('SELECT id FROM users LIMIT 1')) {
    fwrite(STDERR, "This database already has users. Demo data only goes into an empty one.\n");
    exit(1);
}
$password = getenv('LABANCA_DEMO_PASSWORD') ?: temporary_password();
if ($problem = password_problem($password)) {
    fwrite(STDERR, "$problem\n");
    exit(1);
}
$hash = password_hash($password, PASSWORD_DEFAULT);
$people = [ // username, first name, last name, surname, born, invented ID number, administrator
    ['admin', 'Demo', null, 'Admin', '1990-01-01', 10000001, 1],
    ['amina_demo', 'Amina', 'Wanjiru', 'Example', '1994-03-12', 10000002, 0],
    ['brian_demo', 'Brian', 'Otieno', 'Example', '1989-07-25', 10000003, 0],
    ['chebet_demo', 'Chebet', null, 'Example', '1997-11-02', 10000004, 0],
    ['daudi_demo', 'Daudi', 'Mwangi', "O'Sample", '1985-05-19', 10000005, 0],
];
$ids = [];
foreach ($people as list($username, $first, $last, $surname, $born, $id_no, $is_admin)) {
    db_run(
        'INSERT INTO users(username, first_name, last_name, surname, date_of_birth, national_id_no, email_address, phone_number, password, is_admin)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$username, $first, $last, $surname, $born, $id_no, "$username@example.com", '0700' . substr((string)$id_no, -6), $hash, $is_admin]
    );
    $ids[$username] = $conn->insert_id;
}
$steps = [
    deposit_cash($ids['amina_demo'], 5000),
    deposit_cash($ids['brian_demo'], 3200),
    deposit_cash($ids['chebet_demo'], 1500),
    transfer_cash($ids['amina_demo'], $ids['brian_demo'], 750),
    withdraw_cash($ids['brian_demo'], 400),
    transfer_cash($ids['chebet_demo'], $ids['daudi_demo'], 320),
    transfer_cash($ids['brian_demo'], $ids['amina_demo'], 125),
    submitReview('amina_demo', 'N/A', 'amina_demo@example.com', 'The transfer screen is easy to follow.'),
];
foreach ($steps as $step) {
    if (!$step['ok']) {
        fwrite(STDERR, $step['message'] . "\n");
        exit(1);
    }
}
echo "Added " . count($people) . " invented accounts: " . implode(', ', array_keys($ids)) . "\n";
echo getenv('LABANCA_DEMO_PASSWORD') ? "Password: the one in LABANCA_DEMO_PASSWORD\n" : "Password for all of them: $password\n";
