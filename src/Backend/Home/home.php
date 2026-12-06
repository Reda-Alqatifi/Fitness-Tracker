<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';

//! GET home.php -> the daily summary of the logged-in user (home.js):
//! name, weight, bmi, pbf, smm, today's exercises, and today's calories

require_request_method('GET');

$userId = require_logged_in_user();
$userProfile = load_user_profile($DBConnection, $userId);

$todayDate = get_today_date();
$todayDayName = get_today_day_name();

// ///////////////////

//! body numbers
$bodyNumbers = calculate_body_numbers($userProfile);

// ///////////////////

//! today's exercises, from the schedule the user chose (recommended or custom)
//! the weight is always sent in kg (home.js writes "kg" after it)
if ($userProfile['exercise_mode'] === 'custom') {
    $selectExercisesStatement = mysqli_prepare(
        $DBConnection,
        'SELECT name, sets, reps, weight_kg FROM exercises
         WHERE user_id = ? AND FIND_IN_SET(?, training_days) > 0
         ORDER BY id'
    );
    mysqli_stmt_bind_param($selectExercisesStatement, 'is', $userId, $todayDayName);
} else {
    $selectExercisesStatement = mysqli_prepare(
        $DBConnection,
        'SELECT name, sets, reps, weight_kg FROM recommended_exercises
         WHERE FIND_IN_SET(?, training_days) > 0
         ORDER BY id'
    );
    mysqli_stmt_bind_param($selectExercisesStatement, 's', $todayDayName);
}
mysqli_stmt_execute($selectExercisesStatement);
$exercisesResult = mysqli_stmt_get_result($selectExercisesStatement);

$todayExercises = [];
while ($exerciseRow = mysqli_fetch_assoc($exercisesResult)) {
    $todayExercises[] = [
        'name'   => $exerciseRow['name'],
        'sets'   => (int) $exerciseRow['sets'],
        'reps'   => (int) $exerciseRow['reps'],
        'weight' => round((float) $exerciseRow['weight_kg'], 1),
    ];
}
mysqli_stmt_close($selectExercisesStatement);

// ///////////////////

//! today's calories: eaten (sum of today's meals), the goal, and burned (exercises + steps)
$sumCaloriesStatement = mysqli_prepare(
    $DBConnection,
    'SELECT COALESCE(SUM(calories), 0) AS consumed FROM meals WHERE user_id = ? AND meal_date = ?'
);
mysqli_stmt_bind_param($sumCaloriesStatement, 'is', $userId, $todayDate);
mysqli_stmt_execute($sumCaloriesStatement);
$consumedRow = mysqli_fetch_assoc(mysqli_stmt_get_result($sumCaloriesStatement));
mysqli_stmt_close($sumCaloriesStatement);

save_today_activity($DBConnection, $userId);
$todayActivity = load_today_activity($DBConnection, $userId);

// ///////////////////

send_json_response([
    'name'      => $userProfile['name'],
    'weight'    => $userProfile['weight_kg'],
    'bmi'       => $bodyNumbers['bmi'],
    'pbf'       => $bodyNumbers['pbf'],
    'smm'       => $bodyNumbers['muscle_mass'],
    'exercises' => $todayExercises,
    'calories'  => [
        'consumed' => (int) $consumedRow['consumed'],
        'goal'     => calculate_daily_calorie_target($userProfile),
        'burned'   => calculate_calories_burned($todayActivity['exercises_count'], $todayActivity['steps']),
    ],
]);
