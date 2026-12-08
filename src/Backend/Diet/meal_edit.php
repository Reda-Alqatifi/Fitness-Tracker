<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';
require __DIR__ . '/diet_functions.php';

//! POST meal_edit.php -> id, meal-name, protein, carbohydrates, fats, calories
//! the meal keeps its table (source) and its day

require_request_method('POST');

$userId = require_logged_in_user();

$mealId = read_post_integer('id', 'Meal id', 1, PHP_INT_MAX);
$meal = read_meal_form();

// the user can edit only his own meals
require_own_meal($DBConnection, $mealId, $userId);

// ///////////////////

$updateMealStatement = mysqli_prepare(
    $DBConnection,
    'UPDATE meals
     SET name = ?, protein_g = ?, carbs_g = ?, fats_g = ?, calories = ?
     WHERE id = ? AND user_id = ?'
);
mysqli_stmt_bind_param(
    $updateMealStatement,
    'sdddiii',
    $meal['name'], $meal['protein'], $meal['carbohydrates'], $meal['fats'], $meal['calories'], $mealId, $userId
);
mysqli_stmt_execute($updateMealStatement);
mysqli_stmt_close($updateMealStatement);

send_json_response(['message' => 'Meal updated']);
