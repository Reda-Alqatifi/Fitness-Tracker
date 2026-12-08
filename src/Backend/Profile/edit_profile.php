<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';

//! POST edit_profile.php -> name, birthdate, height, weight, target-weight (optional), gender, goal, activity

require_request_method('POST');

$userId = require_logged_in_user();

// ///////////////////

$name = read_post_text('name', 'Name', 2, 50);
$birthdate = read_post_date('birthdate', 'Birthdate', '1926-01-01', '2016-12-31');
$height = read_post_number('height', 'Height', 50, 250);
$weight = read_post_number('weight', 'Weight', 20, 300);
$targetWeight = read_post_optional_number('target-weight', 'Target weight', 20, 300);
$gender = read_post_choice('gender', 'Gender', ['male', 'female']);
$goal = read_post_choice('goal', 'Goal', ['lose', 'gain', 'maintain']);
$activity = read_post_choice('activity', 'Activity level', ['sedentary', 'light', 'moderate', 'very']);

// ///////////////////

//! the target weight must agree with the goal (the same rules as profile.js)
const MAINTAIN_RANGE_KG = 2;

if ($targetWeight !== null) {
    if ($goal === 'lose' && $targetWeight >= $weight) {
        send_json_error('To lose weight, the target weight must be lower than your weight');
    }
    if ($goal === 'gain' && $targetWeight <= $weight) {
        send_json_error('To gain weight, the target weight must be higher than your weight');
    }
    if ($goal === 'maintain' && abs($targetWeight - $weight) > MAINTAIN_RANGE_KG) {
        send_json_error('To maintain weight, the target weight must be within ' . MAINTAIN_RANGE_KG . ' kg of your weight');
    }
}

// ///////////////////

//! save the name, the profile, and today's weight (for the weight chart in reports)
$todayDate = get_today_date();

mysqli_begin_transaction($DBConnection);

try {
    $updateUserStatement = mysqli_prepare($DBConnection, 'UPDATE users SET name = ? WHERE id = ?');
    mysqli_stmt_bind_param($updateUserStatement, 'si', $name, $userId);
    mysqli_stmt_execute($updateUserStatement);
    mysqli_stmt_close($updateUserStatement);

    $updateProfileStatement = mysqli_prepare(
        $DBConnection,
        'UPDATE profiles
         SET birthdate = ?, height_cm = ?, weight_kg = ?, target_weight_kg = ?, gender = ?, goal = ?, activity = ?
         WHERE user_id = ?'
    );
    mysqli_stmt_bind_param(
        $updateProfileStatement,
        'sdddsssi',
        $birthdate, $height, $weight, $targetWeight, $gender, $goal, $activity, $userId
    );
    mysqli_stmt_execute($updateProfileStatement);
    mysqli_stmt_close($updateProfileStatement);

    // one weight per day: the last edit of the day wins
    $saveWeightStatement = mysqli_prepare(
        $DBConnection,
        'INSERT INTO weight_history (user_id, weight_kg, recorded_on) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE weight_kg = VALUES(weight_kg)'
    );
    mysqli_stmt_bind_param($saveWeightStatement, 'ids', $userId, $weight, $todayDate);
    mysqli_stmt_execute($saveWeightStatement);
    mysqli_stmt_close($saveWeightStatement);

    mysqli_commit($DBConnection);
} catch (Throwable $saveException) {
    mysqli_rollback($DBConnection);
    handle_server_error($saveException);
}

send_json_response(['message' => 'Your information was saved']);
