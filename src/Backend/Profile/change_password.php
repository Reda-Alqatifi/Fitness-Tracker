<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';

//! POST change_password.php -> old-password, new-password, confirm-new-password
//! a wrong old password is 400 (NOT 401, because 401 sends the user to the login page)

require_request_method('POST');

$userId = require_logged_in_user();

// ///////////////////

$oldPassword = '';
if (isset($_POST['old-password']) && is_string($_POST['old-password'])) {
    $oldPassword = $_POST['old-password'];
}
if ($oldPassword === '') {
    send_json_error('Please enter your current password');
}

$newPassword = read_post_password('new-password', 8);

$confirmPassword = '';
if (isset($_POST['confirm-new-password']) && is_string($_POST['confirm-new-password'])) {
    $confirmPassword = $_POST['confirm-new-password'];
}
if ($newPassword !== $confirmPassword) {
    send_json_error('The two new passwords do not match');
}

// ///////////////////

//! check the old password
$selectHashStatement = mysqli_prepare($DBConnection, 'SELECT password_hash FROM users WHERE id = ?');
mysqli_stmt_bind_param($selectHashStatement, 'i', $userId);
mysqli_stmt_execute($selectHashStatement);
$userRow = mysqli_fetch_assoc(mysqli_stmt_get_result($selectHashStatement));
mysqli_stmt_close($selectHashStatement);

if ($userRow === null) {
    log_out_user();
    send_json_error('Account not found, please log in again', 401);
}

if (!password_verify($oldPassword, $userRow['password_hash'])) {
    send_json_error('Wrong current password');
}

if ($oldPassword === $newPassword) {
    send_json_error('The new password must be different from the current password');
}

// ///////////////////

//! save the new hash
$newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

$updateHashStatement = mysqli_prepare($DBConnection, 'UPDATE users SET password_hash = ? WHERE id = ?');
mysqli_stmt_bind_param($updateHashStatement, 'si', $newPasswordHash, $userId);
mysqli_stmt_execute($updateHashStatement);
mysqli_stmt_close($updateHashStatement);

send_json_response(['message' => 'Your password was changed']);
