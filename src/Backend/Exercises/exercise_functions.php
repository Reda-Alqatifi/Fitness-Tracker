<?php

//! Functions used only by the files of the Exercises folder.
//! Load it after includes/db.php, helpers.php and farmulas.php.

//! to stop a second load
if (defined('EXERCISE_FUNCTIONS_LOADED')) {
    return;
}
define('EXERCISE_FUNCTIONS_LOADED', true);

//! the most custom exercises one user can have
//! (daily_activity.exercises_count is a TINYINT, so it must stay under 255)
const MAX_CUSTOM_EXERCISES = 50;

// ///////////////////

//! Read the exercise fields of the form (exercise_add.php and exercise_edit.php use the same fields).
//! Returns: name, days (array), unit, weight_kg (always in kg, the database keeps kg)
function read_exercise_form(): array
{
    $exerciseName = read_post_text('exercise-name', 'Exercise name', 1, 100);
    $trainingDays = read_post_day_list('training-days', 'training day');
    $weightUnit = read_post_choice('unit', 'Unit', ['kg', 'lb']);

    $typedWeight = read_post_number('weight', 'Weight', 0, 1000);

    $weightInKilograms = $typedWeight;
    if ($weightUnit === 'lb') {
        $weightInKilograms = convert_pounds_to_kilograms($typedWeight);
    }

    return [
        'name'      => $exerciseName,
        'days'      => $trainingDays,
        'unit'      => $weightUnit,
        'weight_kg' => round($weightInKilograms, 4), // 4 decimals, the same as the column
    ];
}

// ///////////////////

//! Stop with 404 if the exercise does not exist or belongs to another user.
function require_own_exercise(mysqli $databaseConnection, int $exerciseId, int $userId): void
{
    $selectExerciseStatement = mysqli_prepare($databaseConnection, 'SELECT id FROM exercises WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($selectExerciseStatement, 'ii', $exerciseId, $userId);
    mysqli_stmt_execute($selectExerciseStatement);
    $exerciseRow = mysqli_fetch_assoc(mysqli_stmt_get_result($selectExerciseStatement));
    mysqli_stmt_close($selectExerciseStatement);

    if ($exerciseRow === null) {
        send_json_error('Exercise not found', 404);
    }
}

// ///////////////////

//! The weight to show, in the unit the user chose, rounded to 1 decimal.
function weight_in_user_unit(float $weightInKilograms, string $weightUnit): float
{
    if ($weightUnit === 'lb') {
        return round(convert_kilograms_to_pounds($weightInKilograms), 1);
    }

    return round($weightInKilograms, 1);
}

// ///////////////////

//! "sunday,wednesday" (the SET column) -> ["sunday", "wednesday"]
function split_training_days(string $trainingDaysText): array
{
    if ($trainingDaysText === '') {
        return [];
    }

    return explode(',', $trainingDaysText);
}
