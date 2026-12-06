<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';

//! POST register.php -> name, email, password, confirm-password,
//!                      birthdate, height, weight, gender, goal, activity
//! 200 = account created and logged in, 400 = wrong value, 409 = the email is used

require_request_method('POST');

// ///////////////////

//! read and check every field (each helper stops with 400 and a message if the value is wrong)
$name = read_post_text('name', 'Name', 2, 50);
$email = read_post_email('email');
$password = read_post_password('password', 8);

$confirmPassword = '';
if (isset($_POST['confirm-password']) && is_string($_POST['confirm-password'])) {
    $confirmPassword = $_POST['confirm-password'];
}
if ($password !== $confirmPassword) {
    send_json_error('The two passwords do not match');
}

// the same range as the date input in register.html
$birthdate = read_post_date('birthdate', 'Birthdate', '1926-01-01', '2016-12-31');
$height = read_post_number('height', 'Height', 50, 250);
$weight = read_post_number('weight', 'Weight', 20, 300);
$gender = read_post_choice('gender', 'Gender', ['male', 'female']);
$goal = read_post_choice('goal', 'Goal', ['lose', 'gain', 'maintain']);
$activity = read_post_choice('activity', 'Activity level', ['sedentary', 'light', 'moderate', 'very']);

// ///////////////////

//! one account for each email
$checkEmailStatement = mysqli_prepare($DBConnection, 'SELECT id FROM users WHERE email = ?');
mysqli_stmt_bind_param($checkEmailStatement, 's', $email);
mysqli_stmt_execute($checkEmailStatement);
$emailRow = mysqli_fetch_assoc(mysqli_stmt_get_result($checkEmailStatement));
mysqli_stmt_close($checkEmailStatement);

if ($emailRow !== null) {
    send_json_error('This email is already registered', 409);
}

// ///////////////////

//! save the user, the profile and the first weight together (all of them or nothing)
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$todayDate = get_today_date();

mysqli_begin_transaction($DBConnection);

try {
    $insertUserStatement = mysqli_prepare(
        $DBConnection,
        'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)'
    );
    mysqli_stmt_bind_param($insertUserStatement, 'sss', $name, $email, $passwordHash);
    mysqli_stmt_execute($insertUserStatement);
    $newUserId = (int) mysqli_insert_id($DBConnection);
    mysqli_stmt_close($insertUserStatement);

    $insertProfileStatement = mysqli_prepare(
        $DBConnection,
        'INSERT INTO profiles (user_id, birthdate, gender, height_cm, weight_kg, goal, activity)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($insertProfileStatement, 'issddss', $newUserId, $birthdate, $gender, $height, $weight, $goal, $activity);
    mysqli_stmt_execute($insertProfileStatement);
    mysqli_stmt_close($insertProfileStatement);

    $insertWeightStatement = mysqli_prepare(
        $DBConnection,
        'INSERT INTO weight_history (user_id, weight_kg, recorded_on) VALUES (?, ?, ?)'
    );
    mysqli_stmt_bind_param($insertWeightStatement, 'ids', $newUserId, $weight, $todayDate);
    mysqli_stmt_execute($insertWeightStatement);
    mysqli_stmt_close($insertWeightStatement);

    mysqli_commit($DBConnection);
} catch (mysqli_sql_exception $saveException) {
    mysqli_rollback($DBConnection);

    // 1062 = duplicate key: the same email was registered at the same moment
    if ($saveException->getCode() === 1062) {
        send_json_error('This email is already registered', 409);
    }

    handle_server_error($saveException);
}

// ///////////////////

//! log the new user in directly (the page goes to the home page)
log_in_user($newUserId, false);

send_json_response(['message' => 'Account created successfully']);
