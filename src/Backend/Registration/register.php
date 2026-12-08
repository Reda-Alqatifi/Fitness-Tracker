<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';

require_request_method('POST');

// Account information
$name = read_post_text('name', 'Name', 2, 50);
$email = read_post_email('email');
$password = read_post_password('password', 8);

if (!isset($_POST['confirm-password']) || $_POST['confirm-password'] !== $password) {
    send_json_error('The two passwords do not match');
}

// Setup profile information (same limits as register.html)
$birthdate = read_post_date('birthdate', 'Birthdate', '1926-01-01', '2016-12-31');
$height = read_post_number('height', 'Height', 50, 250);
$weight = read_post_number('weight', 'Weight', 20, 300);
$gender = read_post_choice('gender', 'Gender', ['male', 'female']);
$goal = read_post_choice('goal', 'Goal', ['lose', 'gain', 'maintain']);
$activity = read_post_choice('activity', 'Activity level', ['sedentary', 'light', 'moderate', 'very']);

// Only one account for each email
$findEmail = mysqli_prepare($DBConnection, 'SELECT id FROM users WHERE email = ?');
mysqli_stmt_bind_param($findEmail, 's', $email);
mysqli_stmt_execute($findEmail);
$existingUser = mysqli_fetch_assoc(mysqli_stmt_get_result($findEmail));
mysqli_stmt_close($findEmail);

if ($existingUser !== null) {
    send_json_error('An account with this email already exists', 409);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$today = get_today_date();

// Save the user, the profile and the first weight together (all of them, or none)
mysqli_begin_transaction($DBConnection);

try {
    $insertUser = mysqli_prepare($DBConnection, 'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
    mysqli_stmt_bind_param($insertUser, 'sss', $name, $email, $passwordHash);
    mysqli_stmt_execute($insertUser);
    mysqli_stmt_close($insertUser);

    $userId = mysqli_insert_id($DBConnection);

    $insertProfile = mysqli_prepare(
        $DBConnection,
        'INSERT INTO profiles (user_id, birthdate, gender, height_cm, weight_kg, goal, activity)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($insertProfile, 'issddss', $userId, $birthdate, $gender, $height, $weight, $goal, $activity);
    mysqli_stmt_execute($insertProfile);
    mysqli_stmt_close($insertProfile);

    $insertWeight = mysqli_prepare($DBConnection, 'INSERT INTO weight_history (user_id, weight_kg, recorded_on) VALUES (?, ?, ?)');
    mysqli_stmt_bind_param($insertWeight, 'ids', $userId, $weight, $today);
    mysqli_stmt_execute($insertWeight);
    mysqli_stmt_close($insertWeight);

    mysqli_commit($DBConnection);
} catch (Throwable $error) {
    mysqli_rollback($DBConnection);
    handle_server_error($error);
}

// The user is signed in directly after registering
log_in_user($userId, false);

send_json_response(['message' => 'Account created']);
