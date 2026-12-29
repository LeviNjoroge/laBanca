<?php
// form handling and form markup shared by profile.php and admin/admin_profile.php
require_once __DIR__ . '/user_fields.php';

function save_profile_picture($user)
{
    $file = $_FILES['profile_picture'] ?? null;
    if (!$file || is_array($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [false, 'Choose a picture first.'];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > 5 * 1000 * 1000) { // 5MB or less
        return [false, 'File too large to upload!'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, 'There was an error uploading your file! Please try again later.'];
    }
    // look inside the file: its name and extension prove nothing
    $info = @getimagesize($file['tmp_name']);
    $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
    if (!$info || !isset($extensions[$info[2]])) {
        return [false, 'Invalid file type! Use a JPG or PNG picture.'];
    }
    $folder = __DIR__ . '/../profile_picture_images/';
    $name = $user['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $extensions[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $folder . $name)) {
        return [false, 'There was an error uploading your file! Please try again later.'];
    }
    db_run('UPDATE users SET profile_picture = ? WHERE id = ?', [$name, (int)$user['id']]);
    delete_uploaded_picture($user);
    return [true, 'Image uploaded successfully!'];
}

// removes only files this version uploaded for this user, never the shared default
function delete_uploaded_picture($user)
{
    $name = (string)$user['profile_picture'];
    if (preg_match('/\A' . (int)$user['id'] . '_[0-9a-f]{12}\.(jpg|png)\z/', $name)) {
        @unlink(__DIR__ . '/../profile_picture_images/' . $name);
    }
}

function save_profile_details($user)
{
    $input = [];
    $fields = [
        'first_name' => 'first_name', 'last_name' => 'last_name', 'surname' => 'surname',
        'date_of_birth' => 'date_of_birth', 'id' => 'national_id_no', 'username' => 'username',
        'email' => 'email_address', 'phone' => 'phone_number',
    ];
    foreach ($fields as $form_name => $column) {
        if (post($form_name) !== '') { // an empty box means "leave as it is"
            $input[$column] = post($form_name);
        }
    }
    list($clean, $problem) = clean_user_fields($input);
    if ($problem) {
        return [false, $problem];
    }
    if (isset($clean['email_address']) && email_taken($clean['email_address'], (int)$user['id'])) {
        return [false, 'That email address is already in use.'];
    }

    $password = post_password('password');
    if ($password !== '') {
        if (!password_verify(post_password('current_password'), $user['password'])) {
            return [false, 'Current password is incorrect. Nothing was changed.'];
        }
        if ($password !== post_password('confirm_password')) {
            return [false, "Passwords don't match. Nothing was changed."];
        }
        if ($problem = password_problem($password)) {
            return [false, $problem];
        }
        if (password_verify($password, $user['password'])) {
            return [false, 'Choose a password that is different from your current one.'];
        }
        $clean['password'] = password_hash($password, PASSWORD_DEFAULT);
        $clean['must_change_password'] = 0;
    }
    if (!$clean) {
        return [false, 'Nothing to change: fill in at least one box.'];
    }

    // the column names come from the lists above, never from the visitor
    $columns = implode(', ', array_map(fn($column) => "$column = ?", array_keys($clean)));
    try {
        db_run("UPDATE users SET $columns WHERE id = ?", [...array_values($clean), (int)$user['id']]);
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1062) {
            return [false, 'That username, email address or National ID number is already in use.'];
        }
        throw $error;
    }
    if (isset($clean['password'])) {
        start_user_session(['id' => $user['id'], 'password' => $clean['password']]);
    }
    return [true, 'Your profile has been updated successfully!'];
}

// $page is the page to return to; $may_delete allows the user to delete the account
function handle_profile_post($user, $page, $may_delete)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    if (isset($_POST['logout'])) {
        end_user_session();
        redirect(LB_ROOT . 'signin.php');
    }
    if (isset($_POST['submit_changes'])) {
        list($ok, $message) = save_profile_details($user);
    } elseif ($user['must_change_password']) {
        list($ok, $message) = [false, 'Choose a new password first.'];
    } elseif (isset($_POST['change_profile_pic'])) {
        list($ok, $message) = save_profile_picture($user);
    } elseif ($may_delete && isset($_POST['delete_account'])) {
        db_run('DELETE FROM users WHERE id = ? AND is_admin = 0', [(int)$user['id']]);
        delete_uploaded_picture($user);
        end_user_session();
        flash('Your account has been deleted.');
        redirect(LB_ROOT . 'signin.php');
    } else {
        return;
    }
    flash($message, $ok);
    redirect($page);
}

function show_profile_form($user)
{
    ?>
    <?php if ($user['must_change_password']) { ?>
        <p class="notice notice-error" role="alert">You signed in with a temporary password. Choose a new one below to continue.</p>
    <?php } ?>
    <div class="change_details">
        <h3>Edit Personal Information:</h3>
        <form action="" method="post" enctype="multipart/form-data">
            <?php echo csrf_field() ?>
            <img src="<?php echo e(profile_picture($user)) ?>" alt="Your profile picture" id="profile_picture_img"> <br>
            <label for="profile_picture">Change/Add Profile Picture: </label>
            <input type="file" name="profile_picture" id="profile_picture" accept=".jpg, .png, .jpeg" style="border-bottom: none; width:auto">
            <input type="submit" value="Change Profile Picture" name="change_profile_pic" style="border-bottom: none; width:auto; background-color: rgba(0,0,0,0.1); "> <br>
        </form> <hr>

        <form action="" method="post" class="profile_details">
            <?php echo csrf_field() ?>
            <label for="first_name">First Name:</label>
            <input type="text" name="first_name" id="first_name" maxlength="26" placeholder="<?php echo e($user['first_name']) ?>"> <br>

            <label for="last_name">Last Name:</label>
            <input type="text" name="last_name" id="last_name" maxlength="26" placeholder="<?php echo e($user['last_name']) ?>"> <br>

            <label for="surname">Surname:</label>
            <input type="text" name="surname" id="surname" maxlength="26" placeholder="<?php echo e($user['surname']) ?>"> <br><hr>

            <label for="date_of_birth">Date of Birth:</label>
            <input type="date" name="date_of_birth" id="date_of_birth" style="width:auto;"> <br>

            <label for="id">National ID No.:</label>
            <input type="number" name="id" id="id" placeholder="<?php echo e($user['national_id_no']) ?>"> <br> <hr>

            <label for="username">Username:</label>
            <input type="text" name="username" id="username" maxlength="26" autocomplete="username" placeholder="<?php echo e($user['username']) ?>"> <br>

            <label for="email">Email Address:</label>
            <input type="email" name="email" id="email" maxlength="100" placeholder="<?php echo e($user['email_address']) ?>"> <br>

            <label for="phone">Phone Number:</label>
            <input type="tel" name="phone" id="phone" maxlength="16" placeholder="<?php echo e($user['phone_number']) ?>"> <br>

            <label for="current_password">Current Password (only needed to change it):</label>
            <input type="password" name="current_password" id="current_password" autocomplete="current-password"> <br>

            <label for="password">New Password:</label>
            <input type="password" name="password" id="password" minlength="8" autocomplete="new-password"> <br>

            <label for="confirm_password">Confirm Password:</label>
            <input type="password" name="confirm_password" id="confirm_password" autocomplete="new-password"> <br>

            <input type="submit" value="Save Changes" id="submit" name="submit_changes"> <br><hr>
        </form>
    </div>
    <?php
}
