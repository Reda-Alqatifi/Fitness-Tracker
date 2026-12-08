<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';

//! POST steps.php -> steps (today's steps, 0 .. 100000 like the input in exercises.html)

require_request_method('POST');

$userId = require_logged_in_user();

$stepsCount = read_post_integer('steps', 'Steps', 0, 100000);
$todayDate = get_today_date();

// ///////////////////

//! one row per user per day: save the steps (the last value of the day wins)
$saveStepsStatement = mysqli_prepare(
    $DBConnection,
    'INSERT INTO daily_activity (user_id, activity_date, steps) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE steps = VALUES(steps)'
);
mysqli_stmt_bind_param($saveStepsStatement, 'isi', $userId, $todayDate, $stepsCount);
mysqli_stmt_execute($saveStepsStatement);
mysqli_stmt_close($saveStepsStatement);

// keep today's exercise count fresh in the same row
save_today_activity($DBConnection, $userId);

send_json_response(['message' => 'Steps saved']);
