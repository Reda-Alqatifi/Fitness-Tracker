<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/pictures.php';

//! POST delete_account.php -> email, password, confirm-password
//! a wrong email or password is 400 (NOT 401, because 401 sends the user to the login page)

require_request_method('POST');

$userId = require_logged_in_user();

// ///////////////////

$email = read_post_email('email');

$password = '';
if (isset($_POST['password']) && is_string($_POST['password'])) {
    $password = $_POST['password'];
}
if ($password === '') {
    send_json_error('Please enter your password');
}

$confirmPassword = '';
if (isset($_POST['confirm-password']) && is_string($_POST['confirm-password'])) {
    $confirmPassword = $_POST['confirm-password'];
}
if ($password !== $confirmPassword) {
    send_json_error('The two passwords do not match');
}

// ///////////////////

//! the email and the password must be the ones of the logged-in user
$selectUserStatement = mysqli_prepare($DBConnection, 'SELECT email, password_hash FROM users WHERE id = ?');
mysqli_stmt_bind_param($selectUserStatement, 'i', $userId);
mysqli_stmt_execute($selectUserStatement);
$userRow = mysqli_fetch_assoc(mysqli_stmt_get_result($selectUserStatement));
mysqli_stmt_close($selectUserStatement);

if ($userRow === null) {
    log_out_user();
    send_json_error('Account not found, please log in again', 401);
}

if ($userRow['email'] !== $email || !password_verify($password, $userRow['password_hash'])) {
    send_json_error('Wrong email or password');
}

// ///////////////////

//! delete the user. "ON DELETE CASCADE" in FT.SQL deletes the profile, meals, exercises, ... too
$deleteUserStatement = mysqli_prepare($DBConnection, 'DELETE FROM users WHERE id = ?');
mysqli_stmt_bind_param($deleteUserStatement, 'i', $userId);
mysqli_stmt_execute($deleteUserStatement);
mysqli_stmt_close($deleteUserStatement);

//! the picture is a file (not in the database), so delete it by hand
delete_profile_picture($userId);

log_out_user();

send_json_response(['message' => 'Your account was deleted']);
