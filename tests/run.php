<?php
// Small test script without dependencies. See "Running the tests" in README.md.
// It ERASES the test database, so it only accepts a database whose name ends in _test.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$name = getenv('LABANCA_DB_NAME');
if ($name === false || substr($name, -5) !== '_test') {
    fwrite(STDERR, "Set LABANCA_DB_HOST, LABANCA_DB_USER, LABANCA_DB_PASS and LABANCA_DB_NAME first.\nThe name must end in _test, because this script erases that database.\n");
    exit(1);
}
require __DIR__ . '/../api.php';
ini_set('error_log', '/dev/null'); // the tests cause errors on purpose

// ---------- child mode: one payment in its own process, started at an agreed moment ----------
if (($argv[1] ?? '') === 'pay') {
    list(, , $kind, $from, $to, $amount, $start, $times) = $argv;
    $done = 0;
    while (microtime(true) < (float)$start) {
        usleep(100);
    }
    for ($i = 0; $i < $times; $i++) {
        $result = $kind === 'withdraw' ? withdraw_cash($from, $amount) : transfer_cash($from, $to, $amount);
        $done += $result['ok'] ? 1 : 0;
    }
    echo $done;
    exit;
}

// ---------- helpers ----------
$passed = $failed = 0;
function check($what, $ok)
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '  ok    ' : '  FAIL  ') . $what . "\n";
}

function run_together($payments, $times = 1)
{
    $start = microtime(true) + 0.7;
    $running = [];
    foreach ($payments as list($kind, $from, $to, $amount)) {
        $process = proc_open([PHP_BINARY, __FILE__, 'pay', $kind, (string)$from, (string)$to, (string)$amount,
            sprintf('%.4F', $start), (string)$times], [1 => ['pipe', 'w']], $pipes);
        $running[] = [$process, $pipes[1]];
    }
    $done = [];
    foreach ($running as list($process, $pipe)) {
        $done[] = (int)stream_get_contents($pipe);
        proc_close($process);
    }
    return $done;
}

function set_balance($id, $balance)
{
    db_run('UPDATE users SET balance = ? WHERE id = ?', [$balance, $id]);
}

function log_count()
{
    return (int)db_row('SELECT COUNT(*) AS n FROM transactions')['n'];
}

// a tiny browser: keeps cookies, does not follow redirects
class Browser
{
    public $cookies = [], $status, $location, $body;

    public function open($path, $form = null)
    {
        $headers = ["Connection: close"];
        if ($this->cookies) {
            $headers[] = 'Cookie: ' . http_build_query($this->cookies, '', '; ');
        }
        if ($form !== null) {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        $this->body = file_get_contents($GLOBALS['site'] . $path, false, stream_context_create(['http' => [
            'method' => $form === null ? 'GET' : 'POST', 'header' => $headers, 'ignore_errors' => true,
            'follow_location' => 0, 'content' => $form === null ? '' : http_build_query($form),
        ]]));
        $this->status = (int)explode(' ', $http_response_header[0])[1];
        $this->location = '';
        foreach ($http_response_header as $header) {
            if (stripos($header, 'Location: ') === 0) {
                $this->location = substr($header, 10);
            }
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $header, $m)) {
                $this->cookies[$m[1]] = urldecode($m[2]);
            }
        }
        return $this;
    }

    // load the page, copy its hidden form secret and send the form
    public function submit($path, $form)
    {
        preg_match('/name="csrf" value="([0-9a-f]+)"/', $this->open($path)->body, $m);
        return $this->open($path, $form + ['csrf' => $m[1] ?? '']);
    }

    public function sign_in($username, $password)
    {
        return $this->submit('signin.php', ['username' => $username, 'password' => $password, 'signin' => '1']);
    }
}

// ---------- fresh database, invented users ----------
$conn->query('SET FOREIGN_KEY_CHECKS = 0');
foreach (['users', 'transactions', 'reviews', 'schema_info'] as $table) {
    $conn->query("DROP TABLE IF EXISTS `$table`");
}
$conn->multi_query(file_get_contents(__DIR__ . '/../labanca.sql'));
while ($conn->more_results()) {
    $conn->next_result();
}
$passwords = ['ann' => 'ann & "quotes" <ok>', 'ben' => temporary_password(), 'cat' => temporary_password(), 'boss' => temporary_password()];
$id = [];
foreach (array_keys($passwords) as $i => $username) {
    db_run('INSERT INTO users(first_name, surname, date_of_birth, national_id_no, username, password, is_admin) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$username === 'cat' ? '<b>Cat</b>' : ucfirst($username), 'Test', '1990-01-01', 90000001 + $i, $username,
        password_hash($passwords[$username], PASSWORD_DEFAULT), $username === 'boss' ? 1 : 0]);
    $id[$username] = $conn->insert_id;
}

// ---------- start the site on a free port ----------
$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false);
fclose($socket);
$site = "http://$address/";
$server = proc_open([PHP_BINARY, '-S', $address, '-t', dirname(__DIR__)],
    [['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $pipes);
register_shutdown_function(function () use ($server) {
    proc_terminate($server);
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', (int)explode(':', $address)[1]); $i++) {
    usleep(100000);
}

echo "Sign-in\n";
$visitor = new Browser();
$visitor->sign_in('ann', 'wrong password');
check('a wrong password is refused', strpos($visitor->body, 'Incorrect username or password') !== false);
check('after a wrong password the account stays closed', $visitor->open('index.php')->location === 'signin.php');
$visitor->sign_in('nobody', 'wrong password');
check('an unknown user gets the same message', strpos($visitor->body, 'Incorrect username or password') !== false);
$visitor->sign_in("' OR '1'='1", "' OR '1'='1");
check('SQL typed into the form does not sign anyone in', $visitor->open('index.php')->location === 'signin.php');
$forger = new Browser();
$forger->cookies['user_id'] = $id['ann'];
check('a hand-made user_id cookie opens nothing', $forger->open('index.php')->location === 'signin.php');
$ann = new Browser();
$ann->open('signin.php');
$before = $ann->cookies['labanca_session'];
check('the right password opens the account', $ann->sign_in('ann', $passwords['ann'])->location === 'index.php'
    && strpos($ann->open('index.php')->body, 'Hi Ann!') !== false);
check('the session ID changes on sign-in', $ann->cookies['labanca_session'] !== $before);
$chosen = new Browser();
$chosen->cookies['labanca_session'] = 'attackerchosensession00000';
$chosen->open('signin.php');
check('a session ID chosen by someone else is not accepted', $chosen->cookies['labanca_session'] !== 'attackerchosensession00000');

echo "Admin access\n";
$admin_pages = ['admin.php', 'admin_users.php', 'admin_transactions.php', 'admin_reviews.php', 'admin_profile.php'];
$boss = new Browser();
$boss->sign_in('boss', $passwords['boss']);
foreach ($admin_pages as $page) {
    $anonymous = (new Browser())->open("admin/$page");
    $customer = $ann->open("admin/$page");
    check("$page: visitor sent to sign-in, customer refused, admin allowed", $anonymous->status === 303
        && $customer->status === 403 && strpos($customer->body, '90000002') === false && $boss->open("admin/$page")->status === 200);
}
check('names are escaped in the admin list', strpos($boss->open('admin/admin_users.php')->body, '&lt;b&gt;Cat&lt;/b&gt;') !== false
    && strpos($boss->body, '<b>Cat</b>') === false);
$cat = new Browser();
$cat->sign_in('cat', $passwords['cat']);
$boss->submit('admin/admin_users.php', ['user' => 'cat', 'admin_password' => 'wrong', 'reset_password' => '1']);
check('a reset needs the admin\'s own password', $cat->open('index.php')->status === 200);
$boss->submit('admin/admin_users.php', ['user' => 'cat', 'admin_password' => $passwords['boss'], 'reset_password' => '1']);
preg_match('/Temporary password for cat: (\w+)/', $boss->open('admin/admin_users.php')->body, $cat_temporary);
$boss->submit('admin/admin_users.php', ['user' => (string)$id['ben'], 'admin_password' => $passwords['boss'], 'reset_password' => '1']);
preg_match('/Temporary password for ben: (\w+)/', $boss->open('admin/admin_users.php')->body, $ben_temporary);
check('each reset gives a different random password', !empty($cat_temporary[1]) && !empty($ben_temporary[1]) && $cat_temporary[1] !== $ben_temporary[1]);
check('a reset signs the user out everywhere', $cat->open('index.php')->location === 'signin.php');
$cat->sign_in('cat', '0000');
check('the old fixed password 0000 does not work', $cat->open('index.php')->location === 'signin.php');
$cat->sign_in('cat', $cat_temporary[1]);
check('a temporary password only leads to choosing a new one', $cat->open('transactions.php')->location === 'profile.php');
$cat->submit('profile.php', ['current_password' => $cat_temporary[1], 'password' => $passwords['cat'], 'confirm_password' => $passwords['cat'], 'submit_changes' => '1']);
check('after choosing a new password the account works', $cat->open('transactions.php')->status === 200);

echo "Forms\n";
set_balance($id['ann'], 100);
$ann->open('transactions.php', ['deposit' => '50', 'deposit_cash' => '1']);
check('a money form without the hidden secret is refused', $ann->status === 403 && check_balance($id['ann']) === 100);
$ann->submit('transactions.php', ['deposit' => '50', 'deposit_cash' => '1']);
check('the real form works', $ann->status === 303 && check_balance($id['ann']) === 150);

echo "Withdrawals\n";
set_balance($id['ann'], 100);
$ann->submit('transactions.php', ['withdraw' => '101', 'withdraw_cash' => '1']);
check('taking out more than the balance is refused', check_balance($id['ann']) === 100);
foreach (['0', '-5', '1.5', '1e2', 'abc', '', '99999999999999999999'] as $bad) {
    check("amount \"$bad\" is refused", !withdraw_cash($id['ann'], $bad)['ok'] && !deposit_cash($id['ann'], $bad)['ok']
        && !transfer_cash($id['ann'], $id['ben'], $bad)['ok'] && check_balance($id['ann']) === 100);
}
check('the exact balance can be withdrawn', withdraw_cash($id['ann'], '100')['ok'] && check_balance($id['ann']) === 0);
set_balance($id['ann'], 100);
$done = run_together([['withdraw', $id['ann'], 0, 80], ['withdraw', $id['ann'], 0, 80]]);
check('two withdrawals of 80 from 100 at once: one succeeds, 20 left', array_sum($done) === 1 && check_balance($id['ann']) === 20);
try {
    set_balance($id['ann'], -1);
    $refused = false;
} catch (mysqli_sql_exception $error) {
    $refused = true;
}
check('the database itself refuses a negative balance', $refused);

echo "Transfers\n";
set_balance($id['ann'], 100);
set_balance($id['ben'], 50);
set_balance($id['cat'], 0);
$ann->submit('transactions.php', ['to' => (string)$id['cat'], 'transfer' => '30', 'transfer_cash' => '1']);
check('a transfer reaches any user, not just the first', check_balance($id['ann']) === 70 && check_balance($id['cat']) === 30);
$logged = log_count();
check('to yourself: refused', !transfer_cash($id['ann'], $id['ann'], '10')['ok']);
check('to an unknown user: refused', !transfer_cash($id['ann'], '999999', '10')['ok']);
check('to something that is not a number: refused', !transfer_cash($id['ann'], $id['ben'] . ' OR 1=1', '10')['ok']);
check('more than the balance: refused', !transfer_cash($id['ann'], $id['ben'], '71')['ok']);
check('refused transfers change no balance and log nothing', check_balance($id['ann']) === 70 && check_balance($id['ben']) === 50 && log_count() === $logged);

set_balance($id['ann'], 100);
set_balance($id['ben'], 0);
set_balance($id['cat'], 0);
$done = run_together([['transfer', $id['ann'], $id['ben'], 80], ['transfer', $id['ann'], $id['cat'], 80]]);
check('two transfers of 80 from 100 at once: exactly one succeeds', array_sum($done) === 1 && check_balance($id['ann']) === 20
    && check_balance($id['ben']) + check_balance($id['cat']) === 80);

set_balance($id['ann'], 1000);
set_balance($id['ben'], 1000);
set_balance($id['cat'], 1000);
$logged = log_count();
$seconds = microtime(true);
$done = run_together([
    ['transfer', $id['ann'], $id['ben'], 7], ['transfer', $id['ben'], $id['ann'], 5], ['transfer', $id['ben'], $id['cat'], 3],
    ['transfer', $id['cat'], $id['ann'], 11], ['transfer', $id['ann'], $id['cat'], 2], ['transfer', $id['cat'], $id['ben'], 4],
], 50);
$total = check_balance($id['ann']) + check_balance($id['ben']) + check_balance($id['cat']);
check('300 crossing transfers from 6 processes: ' . array_sum($done) . ' done, total still ' . $total, $total === 3000
    && array_sum($done) === 300 && log_count() === $logged + 600);

echo "Failure halfway\n";
// a database trigger breaks the transfer at a chosen point; the banking code is not modified
$breaks = [
    'after the debit, at the credit' => "BEFORE UPDATE ON users FOR EACH ROW IF NEW.id = {$id['ben']} AND NEW.balance > OLD.balance",
    'after both balances changed, at the second log line' => "BEFORE INSERT ON transactions FOR EACH ROW IF NEW.message LIKE 'RECEIVED%'",
];
foreach ($breaks as $where => $rule) {
    set_balance($id['ann'], 500);
    set_balance($id['ben'], 40);
    $logged = log_count();
    $conn->query("CREATE TRIGGER break_transfer $rule THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'broken on purpose'; END IF");
    $result = transfer_cash($id['ann'], $id['ben'], '200');
    $conn->query('DROP TRIGGER break_transfer');
    check("$where: both balances and the log are unchanged", !$result['ok'] && check_balance($id['ann']) === 500
        && check_balance($id['ben']) === 40 && log_count() === $logged);
    check("$where: the visitor sees no database error", strpos($result['message'], 'broken on purpose') === false);
}
check('the same transfer works once the fault is gone', transfer_cash($id['ann'], $id['ben'], '200')['ok']
    && check_balance($id['ann']) === 300 && check_balance($id['ben']) === 240);

echo "\n$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
