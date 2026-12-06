<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';
require __DIR__ . '/diet_functions.php';

//! POST diet_mode.php -> mode (recommended | custom)
//! choosing "recommended" adds today's recommended meals (if they were not added today)

require_request_method('POST');

$userId = require_logged_in_user();

$dietMode = read_post_choice('mode', 'Diet mode', ['recommended', 'custom']);

// ///////////////////

$updateModeStatement = mysqli_prepare($DBConnection, 'UPDATE profiles SET diet_mode = ? WHERE user_id = ?');
mysqli_stmt_bind_param($updateModeStatement, 'si', $dietMode, $userId);
mysqli_stmt_execute($updateModeStatement);
mysqli_stmt_close($updateModeStatement);

// load the profile again (with the new mode), then copy the meals if needed
$userProfile = load_user_profile($DBConnection, $userId);
copy_recommended_meals_for_today($DBConnection, $userProfile);

send_json_response(['message' => 'Diet mode saved']);
