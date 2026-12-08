<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';
require __DIR__ . '/diet_functions.php';

//! GET diet.php -> the diet mode, today's targets, and today's meals (diet.js)
//! source = "recommended" goes to the first table, "custom" goes to the second

require_request_method('GET');

$userId = require_logged_in_user();
$userProfile = load_user_profile($DBConnection, $userId);

// on a new day, the recommended meals are added again
copy_recommended_meals_for_today($DBConnection, $userProfile);

// ///////////////////

//! today's targets
$calorieTarget = calculate_daily_calorie_target($userProfile);
$macroTargets = calculate_protein_fats_carbs_targets($calorieTarget, $userProfile['weight_kg'], $userProfile['goal']);

// ///////////////////

//! today's meals
$todayDate = get_today_date();

$selectMealsStatement = mysqli_prepare(
    $DBConnection,
    'SELECT id, name, protein_g, carbs_g, fats_g, calories, source
     FROM meals
     WHERE user_id = ? AND meal_date = ?
     ORDER BY id'
);
mysqli_stmt_bind_param($selectMealsStatement, 'is', $userId, $todayDate);
mysqli_stmt_execute($selectMealsStatement);
$mealsResult = mysqli_stmt_get_result($selectMealsStatement);

$meals = [];
while ($mealRow = mysqli_fetch_assoc($mealsResult)) {
    // DECIMAL columns come back as text, so turn them into numbers
    $meals[] = [
        'id'            => (int) $mealRow['id'],
        'name'          => $mealRow['name'],
        'protein'       => (float) $mealRow['protein_g'],
        'carbohydrates' => (float) $mealRow['carbs_g'],
        'fats'          => (float) $mealRow['fats_g'],
        'calories'      => (int) $mealRow['calories'],
        'source'        => $mealRow['source'],
    ];
}
mysqli_stmt_close($selectMealsStatement);

// ///////////////////

send_json_response([
    'mode'    => $userProfile['diet_mode'],
    'targets' => [
        'calories'      => $calorieTarget,
        'protein'       => $macroTargets['protein'],
        'carbohydrates' => $macroTargets['carbohydrates'],
        'fats'          => $macroTargets['fats'],
    ],
    'meals'   => $meals,
]);
