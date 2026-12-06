<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';

//! POST login.php -> email, password, remember ("yes" if checked)
//! 200 = logged in, 401 = wrong email or password (Forms.js shows the message, no redirect)

require_request_method('POST');

$email = read_post_email('email');

// read the password without the length rules of the register form (only check it is not empty)
$password = '';
if (isset($_POST['password']) && is_string($_POST['password'])) {
    $password = $_POST['password'];
}
if ($password === '') {
    send_json_error('Please enter your password');
}

$rememberUser = read_post_checkbox('remember');

// ///////////////////

//! find the user by the email
$selectUserStatement = mysqli_prepare($DBConnection, 'SELECT id, password_hash FROM users WHERE email = ?');
mysqli_stmt_bind_param($selectUserStatement, 's', $email);
mysqli_stmt_execute($selectUserStatement);
$userRow = mysqli_fetch_assoc(mysqli_stmt_get_result($selectUserStatement));
mysqli_stmt_close($selectUserStatement);

//! the same message for a wrong email and a wrong password (so nobody can guess which emails exist)
if ($userRow === null || !password_verify($password, $userRow['password_hash'])) {
    send_json_error('Wrong email or password', 401);
}

// ///////////////////

log_in_user((int) $userRow['id'], $rememberUser);

send_json_response(['message' => 'Logged in successfully']);
