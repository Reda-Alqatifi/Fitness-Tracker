<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';
require __DIR__ . '/exercise_functions.php';

//! GET exercises.php -> the mode, today's burned calories and steps,
//!                      the recommended exercises, and the user's custom exercises (exercises.js)

require_request_method('GET');

$userId = require_logged_in_user();
$userProfile = load_user_profile($DBConnection, $userId);

// ///////////////////

//! today's activity (save the count first, so it is fresh)
save_today_activity($DBConnection, $userId);
$todayActivity = load_today_activity($DBConnection, $userId);

$burnedCalories = calculate_calories_burned($todayActivity['exercises_count'], $todayActivity['steps']);

// ///////////////////

//! the recommended exercises (the same for everyone, always in kg)
$recommendedExercises = [];

$recommendedResult = mysqli_query(
    $DBConnection,
    'SELECT name, weight_kg, training_days FROM recommended_exercises ORDER BY id'
);
while ($exerciseRow = mysqli_fetch_assoc($recommendedResult)) {
    $recommendedExercises[] = [
        'name'   => $exerciseRow['name'],
        'days'   => split_training_days($exerciseRow['training_days']),
        'weight' => round((float) $exerciseRow['weight_kg'], 1),
        'unit'   => 'kg',
    ];
}

// ///////////////////

//! the user's custom exercises (the weight in the unit the user chose)
$customExercises = [];

$selectCustomStatement = mysqli_prepare(
    $DBConnection,
    'SELECT id, name, weight_kg, unit, training_days FROM exercises WHERE user_id = ? ORDER BY id'
);
mysqli_stmt_bind_param($selectCustomStatement, 'i', $userId);
mysqli_stmt_execute($selectCustomStatement);
$customResult = mysqli_stmt_get_result($selectCustomStatement);

while ($exerciseRow = mysqli_fetch_assoc($customResult)) {
    $customExercises[] = [
        'id'     => (int) $exerciseRow['id'],
        'name'   => $exerciseRow['name'],
        'days'   => split_training_days($exerciseRow['training_days']),
        'weight' => weight_in_user_unit((float) $exerciseRow['weight_kg'], $exerciseRow['unit']),
        'unit'   => $exerciseRow['unit'],
    ];
}
mysqli_stmt_close($selectCustomStatement);

// ///////////////////

send_json_response([
    'mode'        => $userProfile['exercise_mode'],
    'burned'      => $burnedCalories,
    'steps'       => $todayActivity['steps'],
    'recommended' => $recommendedExercises,
    'custom'      => $customExercises,
]);
