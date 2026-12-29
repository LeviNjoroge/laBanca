<?php
// validation shared by the registration form and both profile pages

// Checks only the fields present in $input. Returns [clean values by column, error message or null].
function clean_user_fields($input)
{
    $clean = [];
    foreach (['first_name' => 'First name', 'last_name' => 'Last name', 'surname' => 'Surname'] as $field => $label) {
        if (isset($input[$field])) {
            if (mb_strlen($input[$field]) > 26 || preg_match('/[\x00-\x1F\x7F]/', $input[$field])) {
                return [[], "$label must be 26 characters or fewer."];
            }
            $clean[$field] = $input[$field];
        }
    }
    if (isset($input['date_of_birth'])) {
        $date = DateTime::createFromFormat('!Y-m-d', $input['date_of_birth']);
        if (!$date || $date->format('Y-m-d') !== $input['date_of_birth'] || $date > new DateTime() || $date->format('Y') < 1900) {
            return [[], 'Enter a valid date of birth.'];
        }
        $clean['date_of_birth'] = $input['date_of_birth'];
    }
    if (isset($input['national_id_no'])) {
        if (!preg_match('/\A[1-9][0-9]{0,9}\z/', $input['national_id_no']) || (int)$input['national_id_no'] > 2147483647) {
            return [[], 'Enter a valid National ID number.'];
        }
        $clean['national_id_no'] = (int)$input['national_id_no'];
    }
    if (isset($input['username'])) {
        // at least one letter, so a username can never be mistaken for a user ID; no @, so never for an email
        if (!preg_match('/\A(?=.*[A-Za-z])[A-Za-z0-9_.\-]{3,26}\z/', $input['username'])) {
            return [[], 'Username must be 3 to 26 letters, numbers, dots, dashes or underscores, with at least one letter.'];
        }
        $clean['username'] = $input['username'];
    }
    if (isset($input['email_address'])) {
        if (strlen($input['email_address']) > 100 || !filter_var($input['email_address'], FILTER_VALIDATE_EMAIL)) {
            return [[], 'Enter a valid email address.'];
        }
        $clean['email_address'] = $input['email_address'];
    }
    if (isset($input['phone_number'])) {
        if (!preg_match('/\A\+?[0-9]{7,15}\z/', $input['phone_number'])) {
            return [[], 'Enter a valid phone number, digits only.'];
        }
        $clean['phone_number'] = $input['phone_number'];
    }
    return [$clean, null];
}

// true when another account already uses this email address
function email_taken($email, $except_id = 0)
{
    return (bool)db_row('SELECT id FROM users WHERE email_address = ? AND id <> ?', [$email, $except_id]);
}
