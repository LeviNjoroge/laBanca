<?php
// the registration form
require "api.php";
require "components/user_fields.php";

if (isset($_POST["signup"])) {
    $input = [
        "first_name" => post("first_name"), "surname" => post("surname"), "date_of_birth" => post("date_of_birth"),
        "national_id_no" => post("id"), "username" => post("username"),
    ];
    foreach (["last_name" => "last_name", "email" => "email_address", "phone" => "phone_number"] as $form_name => $column) {
        if (post($form_name) !== "") { // optional fields
            $input[$column] = post($form_name);
        }
    }
    list($clean, $error) = clean_user_fields($input);
    if (!$error && ($clean["first_name"] === "" || $clean["surname"] === "")) {
        $error = "First name and surname are required.";
    }
    $error = $error ?? password_problem(post_password("password"));
    if (!$error && isset($clean["email_address"]) && email_taken($clean["email_address"])) {
        $error = "That username, email address or National ID number is already in use.";
    }
    if (!$error) {
        $clean["password"] = password_hash(post_password("password"), PASSWORD_DEFAULT);
        // the column names come from the lists above, never from the visitor
        $columns = implode(", ", array_keys($clean));
        $marks = implode(", ", array_fill(0, count($clean), "?"));
        try {
            db_run("INSERT INTO users($columns) VALUES ($marks)", array_values($clean));
            flash("Your account is ready. Please sign in.");
            redirect("signin.php");
        } catch (mysqli_sql_exception $problem) {
            if ($problem->getCode() === 1062) {
                $error = "That username, email address or National ID number is already in use.";
            } else {
                error_log("LaBanca: " . $problem->getMessage());
                $error = "Could not register user. Try again later!";
            }
        }
    }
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
        <h1>Welcome to LaBanca!</h1>
        <h2>Registration Form</h2>
        <p>LaBanca is a learning simulation. Please use invented details, not your real ones.</p>
        <form action="" method="post">
            <?php echo csrf_field() ?>
            <label for="first_name">First Name<span style="color: red;" title="This field is required">*</span>:</label> 
            <input type="text" name="first_name" id="first_name" maxlength="26" value="<?php echo e(post("first_name")) ?>" placeholder="Joe" required> <br>

            <label for="last_name">Last Name:</label> 
            <input type="text" name="last_name" id="last_name" maxlength="26" value="<?php echo e(post("last_name")) ?>" placeholder="William"> <br>  

            <label for="surname">Surname<span style="color: red;" title="This field is required">*</span>:</label>
            <input type="text" name="surname" id="surname" maxlength="26" value="<?php echo e(post("surname")) ?>" placeholder="Doe" required> <br><hr>

            <label for="date_of_birth">Date of Birth<span style="color: red;" title="This field is required">*</span>:</label> 
            <input type="date" name="date_of_birth" id="date_of_birth" value="<?php echo e(post("date_of_birth")) ?>" required> <br>

            <label for="id">National ID No.<span style="color: red;" title="This field is required">*</span>:</label> 
            <input type="number" name="id" id="id" value="<?php echo e(post("id")) ?>" placeholder="88888888" required> <br> <hr>

            <label for="username">Username<span style="color: red;" title="This field is required">*</span>:</label> 
            <input type="text" name="username" id="username" maxlength="26" value="<?php echo e(post("username")) ?>" placeholder="joedoe01" required> <br>

            <label for="email">Email Address:</label> 
            <input type="email" name="email" id="email" maxlength="100" value="<?php echo e(post("email")) ?>" placeholder="example@email.com"> <br>

            <label for="phone">Phone Number:</label> 
            <input type="tel" name="phone" id="phone" maxlength="16" value="<?php echo e(post("phone")) ?>" placeholder="0712345678"> <br>

            <label for="password">Password<span style="color: red;" title="This field is required">*</span>:</label> 
            <input type="password" name="password" id="password" minlength="8" autocomplete="new-password" required> <br>

            <input type="submit" value="Submit" name="signup" id="submit">  Already registered? <a href="signin.php">Log in here</a>!<br>

            <p id="error" role="alert"><?php echo e($error ?? "") ?></p>
        </form>
    </div>
</body>
</html>
