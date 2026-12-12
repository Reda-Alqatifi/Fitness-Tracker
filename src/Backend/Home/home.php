<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/pictures.php';
require __DIR__ . '/../includes/farmulas.php';

// ////////////////////////////

//! Today's exercises from the schedule the user chose (profiles.exercise_mode):
//! the catalog for 'recommended', the user's own for 'custom'.
//! Returns [ ['name' => string, 'sets' => int, 'reps' => int, 'weight' => float], ... ]
function load_today_exercises(mysqli $databaseConnection, int $userId, string $exerciseMode): array
{
    $todayDayName = get_today_day_name();

    // FIND_IN_SET looks for today's day name inside the SET column "training_days".
    if ($exerciseMode === 'custom') {
        $selectExercisesStatement = mysqli_prepare(
            $databaseConnection,
            'SELECT name, sets, reps, weight_kg
             FROM exercises
             WHERE user_id = ? AND FIND_IN_SET(?, training_days) > 0
             ORDER BY id'
        );
        mysqli_stmt_bind_param($selectExercisesStatement, 'is', $userId, $todayDayName);
    } else {
        $selectExercisesStatement = mysqli_prepare(
            $databaseConnection,
            'SELECT name, sets, reps, weight_kg
             FROM recommended_exercises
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
            // DECIMAL comes back as text, and it is stored with 4 decimals, so send 1 decimal
            'weight' => round((float) $exerciseRow['weight_kg'], 1),
        ];
    }
    mysqli_stmt_close($selectExercisesStatement);

    return $todayExercises;
}

// ////////////

//! Calories eaten today (0 when there are no meals today).
function load_today_consumed_calories(mysqli $databaseConnection, int $userId): int
{
    $todayDate = get_today_date();

    $selectMealsStatement = mysqli_prepare(
        $databaseConnection,
        'SELECT SUM(calories) AS consumed_total
         FROM meals
         WHERE user_id = ? AND meal_date = ?'
    );
    mysqli_stmt_bind_param($selectMealsStatement, 'is', $userId, $todayDate);
    mysqli_stmt_execute($selectMealsStatement);
    $mealsRow = mysqli_fetch_assoc(mysqli_stmt_get_result($selectMealsStatement));
    mysqli_stmt_close($selectMealsStatement);

    // SUM() gives NULL when there are no rows
    if ($mealsRow === null || $mealsRow['consumed_total'] === null) {
        return 0;
    }

    return (int) $mealsRow['consumed_total'];
}

// ////////////////////////////

//! the request

require_request_method('GET');
$userId = require_logged_in_user();

try {
    // stops with 401 if the account no longer exists
    $userProfile = load_user_profile($DBConnection, $userId);

    // ! body stats
    $bodyNumbers = calculate_body_numbers($userProfile);

    // ! today's exercises
    $todayExercises = load_today_exercises($DBConnection, $userId, (string) $userProfile['exercise_mode']);

    // ! today's calories (save today's exercise count first, so "burned" is up to date)
    save_today_activity($DBConnection, $userId);
    $todayActivity = load_today_activity($DBConnection, $userId);

    $todayCalories = [
        'consumed' => load_today_consumed_calories($DBConnection, $userId),
        'goal'     => calculate_daily_calorie_target($userProfile),
        'burned'   => calculate_calories_burned($todayActivity['exercises_count'], $todayActivity['steps']),
    ];
} catch (Throwable $caughtException) {
    handle_server_error($caughtException);
}

send_json_response([
    'name'       => $userProfile['name'],
    'hasPicture' => find_profile_picture($userId) !== null, // the picture itself comes from Profile/picture.php
    'weight'     => round($userProfile['weight_kg'], 1),
    'bmi'        => $bodyNumbers['bmi'],
    'pbf'        => $bodyNumbers['pbf'],
    'smm'        => $bodyNumbers['muscle_mass'],
    'exercises'  => $todayExercises,
    'calories'   => $todayCalories,
]);
