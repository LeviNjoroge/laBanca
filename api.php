<?php
// core banking functions, used by the pages, the demo data and the tests
// each money function returns ['ok' => true or false, 'message' => text to show]

require_once __DIR__ . '/components/bootstrap.php';

class BankingError extends Exception {} // a refusal whose message is safe to show

// check user's balance
function check_balance($id)
{
    $row = db_row('SELECT balance FROM users WHERE id = ?', [(int)$id]);
    return $row ? (int)$row['balance'] : 0;
}

// Money is whole dollars. Returns the amount as an int, or null for zero, negative,
// fractional, non-numeric and oversized input.
function parse_amount($input)
{
    $input = is_int($input) ? (string)$input : $input;
    if (!is_string($input) || !preg_match('/\A[1-9][0-9]{0,9}\z/', trim($input))) {
        return null;
    }
    $amount = (int)trim($input);
    return $amount <= LB_MAX_MONEY ? $amount : null;
}

function record_transaction($user_id, $message)
{
    db_run('INSERT INTO transactions(user_id, message) VALUES (?, ?)', [(string)$user_id, $message]);
}

// lock one account row until the end of the transaction, so nobody else can change it meanwhile
function lock_account($id)
{
    return db_row('SELECT id, balance FROM users WHERE id = ? FOR UPDATE', [$id]);
}

// run $work in one database transaction: all of it happens, or none of it
function in_transaction($work, $failure_message)
{
    $conn = $GLOBALS['conn'];
    for ($attempt = 1; ; $attempt++) {
        try {
            $conn->begin_transaction();
            $message = $work();
            $conn->commit();
            return ['ok' => true, 'message' => $message];
        } catch (Throwable $error) {
            try {
                $conn->rollback();
            } catch (Throwable $lost) {
                // connection lost: the server rolls back by itself
            }
            if ($error instanceof BankingError) {
                return ['ok' => false, 'message' => $error->getMessage()];
            }
            if ($error->getCode() === 1213 && $attempt < 3) {
                continue; // deadlock: nothing was saved, so it is safe to try again
            }
            error_log('LaBanca: ' . $error->getMessage());
            return ['ok' => false, 'message' => $failure_message];
        }
    }
}

// user can deposit some amount
function deposit_cash($user_id, $amount)
{
    $amount = parse_amount($amount);
    if ($amount === null) {
        return ['ok' => false, 'message' => 'Enter a whole amount greater than zero.'];
    }
    $user_id = (int)$user_id;
    return in_transaction(function () use ($user_id, $amount) {
        $account = lock_account($user_id);
        if (!$account) {
            throw new BankingError('Account not found.');
        }
        if ($account['balance'] + $amount > LB_MAX_MONEY) {
            throw new BankingError('That deposit is too large for this account.');
        }
        db_run('UPDATE users SET balance = balance + ? WHERE id = ?', [$amount, $user_id]);
        record_transaction($user_id, "DEPOSITED \${$amount}");
        return "\${$amount} successfully deposited.";
    }, 'We could not deposit your money. Your balance has not changed.');
}

function withdraw_cash($user_id, $amount)
{
    $amount = parse_amount($amount);
    if ($amount === null) {
        return ['ok' => false, 'message' => 'Enter a whole amount greater than zero.'];
    }
    $user_id = (int)$user_id;
    return in_transaction(function () use ($user_id, $amount) {
        $account = lock_account($user_id);
        if (!$account) {
            throw new BankingError('Account not found.');
        }
        if ($account['balance'] < $amount) {
            throw new BankingError('You do not have enough money for that withdrawal.');
        }
        db_run('UPDATE users SET balance = balance - ? WHERE id = ?', [$amount, $user_id]);
        record_transaction($user_id, "WITHDREW \${$amount}");
        return "\${$amount} successfully withdrawn.";
    }, 'We could not withdraw your money. Your balance has not changed.');
}

// user can transfer cash to another user
function transfer_cash($from, $to, $amount)
{
    $amount = parse_amount($amount);
    if ($amount === null) {
        return ['ok' => false, 'message' => 'Enter a whole amount greater than zero.'];
    }
    $to = parse_amount($to); // user IDs follow the same rule: a whole number above zero
    if ($to === null) {
        return ['ok' => false, 'message' => 'Recipient not found.'];
    }
    $from = (int)$from;
    if ($from === $to) {
        return ['ok' => false, 'message' => 'You cannot transfer money to your own account.'];
    }
    return in_transaction(function () use ($from, $to, $amount) {
        // always lock the lower ID first, so two opposite transfers cannot block each other
        $accounts = [];
        foreach ([min($from, $to), max($from, $to)] as $id) {
            $accounts[$id] = lock_account($id);
        }
        if (!$accounts[$from]) {
            throw new BankingError('Account not found.');
        }
        if (!$accounts[$to]) {
            throw new BankingError('Recipient not found.');
        }
        if ($accounts[$from]['balance'] < $amount) {
            throw new BankingError('You do not have enough money for that transfer.');
        }
        if ($accounts[$to]['balance'] + $amount > LB_MAX_MONEY) {
            throw new BankingError('The recipient cannot receive that amount.');
        }
        db_run('UPDATE users SET balance = balance - ? WHERE id = ?', [$amount, $from]);
        db_run('UPDATE users SET balance = balance + ? WHERE id = ?', [$amount, $to]);
        record_transaction($from, "TRANSFERRED \${$amount} TO USER_{$to}");
        record_transaction($to, "RECEIVED \${$amount} FROM USER_{$from}");
        return "\${$amount} successfully transferred to USER_{$to}.";
    }, 'We could not make that transfer. No money has moved.');
}

function submitReview($username, $telephone, $email, $message)
{
    if ($message === '' || mb_strlen($message) > 500) {
        return ['ok' => false, 'message' => 'Write a message of up to 500 characters.'];
    }
    db_run(
        'INSERT INTO reviews(username, email_address, telephone, message) VALUES (?, ?, ?, ?)',
        [$username, $email ?: 'N/A', $telephone ?: 'N/A', $message]
    );
    return ['ok' => true, 'message' => 'Review submitted successfully!'];
}
