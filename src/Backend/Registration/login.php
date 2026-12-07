<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';

require_request_method('POST');

$email = read_post_email('email');
$password = read_post_password('password', 1);
$rememberUser = read_post_checkbox('remember');

// Find the user by the email
$findUser = mysqli_prepare($DBConnection, 'SELECT id, password_hash FROM users WHERE email = ?');
mysqli_stmt_bind_param($findUser, 's', $email);
mysqli_stmt_execute($findUser);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($findUser));
mysqli_stmt_close($findUser);

// The same message for a wrong email or a wrong password
if ($user === null || !password_verify($password, $user['password_hash'])) {
    send_json_error('Wrong email or password', 401);
}

// "Remember me" keeps the user signed in for 30 days
log_in_user((int) $user['id'], $rememberUser);

send_json_response(['message' => 'Signed in']);
