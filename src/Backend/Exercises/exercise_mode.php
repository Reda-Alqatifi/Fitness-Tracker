<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';

//! POST exercise_mode.php -> mode (recommended | custom)

require_request_method('POST');

$userId = require_logged_in_user();

$exerciseMode = read_post_choice('mode', 'Exercise mode', ['recommended', 'custom']);

// ///////////////////

$updateModeStatement = mysqli_prepare($DBConnection, 'UPDATE profiles SET exercise_mode = ? WHERE user_id = ?');
mysqli_stmt_bind_param($updateModeStatement, 'si', $exerciseMode, $userId);
mysqli_stmt_execute($updateModeStatement);
mysqli_stmt_close($updateModeStatement);

// today's exercise count depends on the chosen schedule
save_today_activity($DBConnection, $userId);

send_json_response(['message' => 'Exercise mode saved']);
