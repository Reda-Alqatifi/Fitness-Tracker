<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';
require __DIR__ . '/diet_functions.php';

//! POST meal_add.php -> meal-name, protein, carbohydrates, fats, calories
//! the new meal is a "custom" meal of today

require_request_method('POST');

$userId = require_logged_in_user();

$meal = read_meal_form();
$todayDate = get_today_date();

// ///////////////////

$insertMealStatement = mysqli_prepare(
    $DBConnection,
    "INSERT INTO meals (user_id, name, protein_g, carbs_g, fats_g, calories, meal_date, source)
     VALUES (?, ?, ?, ?, ?, ?, ?, 'custom')"
);
mysqli_stmt_bind_param(
    $insertMealStatement,
    'isdddis',
    $userId, $meal['name'], $meal['protein'], $meal['carbohydrates'], $meal['fats'], $meal['calories'], $todayDate
);
mysqli_stmt_execute($insertMealStatement);
$newMealId = (int) mysqli_insert_id($DBConnection);
mysqli_stmt_close($insertMealStatement);

send_json_response(['message' => 'Meal added', 'id' => $newMealId]);
