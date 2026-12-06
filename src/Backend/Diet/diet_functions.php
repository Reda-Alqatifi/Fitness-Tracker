<?php

//! Functions used only by the files of the Diet folder.
//! Load it after includes/db.php, helpers.php and farmulas.php.

//! to stop a second load
if (defined('DIET_FUNCTIONS_LOADED')) {
    return;
}
define('DIET_FUNCTIONS_LOADED', true);

// ///////////////////

//! Copy the recommended meals into today's meals ONE time a day
//! (only when the user follows the recommended diet).
//! profiles.recommended_meals_on keeps the last day they were copied,
//! so opening the page again (or deleting a meal) does not copy them again.
function copy_recommended_meals_for_today(mysqli $databaseConnection, array $userProfile): void
{
    $todayDate = get_today_date();

    if ($userProfile['diet_mode'] !== 'recommended') {
        return;
    }
    if ($userProfile['recommended_meals_on'] === $todayDate) {
        return;
    }

    $userId = (int) $userProfile['user_id'];
    $goal = (string) $userProfile['goal'];

    mysqli_begin_transaction($databaseConnection);

    try {
        // the meals that fit any goal (goal IS NULL) + the meals of the user's goal
        $copyMealsStatement = mysqli_prepare(
            $databaseConnection,
            "INSERT INTO meals (user_id, name, protein_g, carbs_g, fats_g, calories, meal_date, source)
             SELECT ?, name, protein_g, carbs_g, fats_g, calories, ?, 'recommended'
             FROM recommended_meals
             WHERE goal IS NULL OR goal = ?
             ORDER BY id"
        );
        mysqli_stmt_bind_param($copyMealsStatement, 'iss', $userId, $todayDate, $goal);
        mysqli_stmt_execute($copyMealsStatement);
        mysqli_stmt_close($copyMealsStatement);

        $saveDayStatement = mysqli_prepare(
            $databaseConnection,
            'UPDATE profiles SET recommended_meals_on = ? WHERE user_id = ?'
        );
        mysqli_stmt_bind_param($saveDayStatement, 'si', $todayDate, $userId);
        mysqli_stmt_execute($saveDayStatement);
        mysqli_stmt_close($saveDayStatement);

        mysqli_commit($databaseConnection);
    } catch (Throwable $copyException) {
        mysqli_rollback($databaseConnection);
        handle_server_error($copyException);
    }
}

// ///////////////////

//! Read the meal fields of the form (meal_add.php and meal_edit.php use the same fields).
//! Returns: name, protein, carbohydrates, fats, calories
function read_meal_form(): array
{
    return [
        'name'          => read_post_text('meal-name', 'Meal name', 1, 100),
        'protein'       => read_post_number('protein', 'Protein', 0, 1000),
        'carbohydrates' => read_post_number('carbohydrates', 'Carbohydrates', 0, 1000),
        'fats'          => read_post_number('fats', 'Fats', 0, 1000),
        'calories'      => read_post_integer('calories', 'Calories', 0, 10000),
    ];
}

// ///////////////////

//! Stop with 404 if the meal does not exist or belongs to another user.
function require_own_meal(mysqli $databaseConnection, int $mealId, int $userId): void
{
    $selectMealStatement = mysqli_prepare($databaseConnection, 'SELECT id FROM meals WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($selectMealStatement, 'ii', $mealId, $userId);
    mysqli_stmt_execute($selectMealStatement);
    $mealRow = mysqli_fetch_assoc(mysqli_stmt_get_result($selectMealStatement));
    mysqli_stmt_close($selectMealStatement);

    if ($mealRow === null) {
        send_json_error('Meal not found', 404);
    }
}
