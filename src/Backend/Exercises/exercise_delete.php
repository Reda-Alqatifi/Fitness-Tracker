<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';
require __DIR__ . '/exercise_functions.php';

//! POST exercise_delete.php -> id

require_request_method('POST');

$userId = require_logged_in_user();

$exerciseId = read_post_integer('id', 'Exercise id', 1, PHP_INT_MAX);

// the user can delete only his own exercises
require_own_exercise($DBConnection, $exerciseId, $userId);

// ///////////////////

$deleteExerciseStatement = mysqli_prepare($DBConnection, 'DELETE FROM exercises WHERE id = ? AND user_id = ?');
mysqli_stmt_bind_param($deleteExerciseStatement, 'ii', $exerciseId, $userId);
mysqli_stmt_execute($deleteExerciseStatement);
mysqli_stmt_close($deleteExerciseStatement);

// today's exercise count may change
save_today_activity($DBConnection, $userId);

send_json_response(['message' => 'Exercise deleted']);
