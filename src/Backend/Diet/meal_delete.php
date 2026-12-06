<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';
require __DIR__ . '/diet_functions.php';

//! POST meal_delete.php -> id

require_request_method('POST');

$userId = require_logged_in_user();

$mealId = read_post_integer('id', 'Meal id', 1, PHP_INT_MAX);

// the user can delete only his own meals
require_own_meal($DBConnection, $mealId, $userId);

// ///////////////////

$deleteMealStatement = mysqli_prepare($DBConnection, 'DELETE FROM meals WHERE id = ? AND user_id = ?');
mysqli_stmt_bind_param($deleteMealStatement, 'ii', $mealId, $userId);
mysqli_stmt_execute($deleteMealStatement);
mysqli_stmt_close($deleteMealStatement);

send_json_response(['message' => 'Meal deleted']);
