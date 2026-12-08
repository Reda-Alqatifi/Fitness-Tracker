<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';
require __DIR__ . '/exercise_functions.php';

//! POST exercise_edit.php -> id, exercise-name, training-days[], weight, unit (kg | lb)

require_request_method('POST');

$userId = require_logged_in_user();

$exerciseId = read_post_integer('id', 'Exercise id', 1, PHP_INT_MAX);
$exercise = read_exercise_form();

// the user can edit only his own exercises
require_own_exercise($DBConnection, $exerciseId, $userId);

// ///////////////////

$trainingDaysText = implode(',', $exercise['days']);

$updateExerciseStatement = mysqli_prepare(
    $DBConnection,
    'UPDATE exercises SET name = ?, weight_kg = ?, unit = ?, training_days = ? WHERE id = ? AND user_id = ?'
);
mysqli_stmt_bind_param(
    $updateExerciseStatement,
    'sdssii',
    $exercise['name'], $exercise['weight_kg'], $exercise['unit'], $trainingDaysText, $exerciseId, $userId
);
mysqli_stmt_execute($updateExerciseStatement);
mysqli_stmt_close($updateExerciseStatement);

// the days may change, so today's exercise count may change too
save_today_activity($DBConnection, $userId);

send_json_response(['message' => 'Exercise updated']);
