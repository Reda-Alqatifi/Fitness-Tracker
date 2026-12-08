<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';
require __DIR__ . '/exercise_functions.php';

//! POST exercise_add.php -> exercise-name, training-days[], weight, unit (kg | lb)

require_request_method('POST');

$userId = require_logged_in_user();

$exercise = read_exercise_form();

// ///////////////////

//! a limit for the number of custom exercises
$countStatement = mysqli_prepare($DBConnection, 'SELECT COUNT(*) AS exercises_total FROM exercises WHERE user_id = ?');
mysqli_stmt_bind_param($countStatement, 'i', $userId);
mysqli_stmt_execute($countStatement);
$countRow = mysqli_fetch_assoc(mysqli_stmt_get_result($countStatement));
mysqli_stmt_close($countStatement);

if ((int) $countRow['exercises_total'] >= MAX_CUSTOM_EXERCISES) {
    send_json_error('You can have at most ' . MAX_CUSTOM_EXERCISES . ' custom exercises');
}

// ///////////////////

//! the SET column takes the days as one text: "sunday,wednesday"
$trainingDaysText = implode(',', $exercise['days']);

$insertExerciseStatement = mysqli_prepare(
    $DBConnection,
    'INSERT INTO exercises (user_id, name, weight_kg, unit, training_days) VALUES (?, ?, ?, ?, ?)'
);
mysqli_stmt_bind_param(
    $insertExerciseStatement,
    'isdss',
    $userId, $exercise['name'], $exercise['weight_kg'], $exercise['unit'], $trainingDaysText
);
mysqli_stmt_execute($insertExerciseStatement);
$newExerciseId = (int) mysqli_insert_id($DBConnection);
mysqli_stmt_close($insertExerciseStatement);

// today's exercise count may change
save_today_activity($DBConnection, $userId);

send_json_response(['message' => 'Exercise added', 'id' => $newExerciseId]);
