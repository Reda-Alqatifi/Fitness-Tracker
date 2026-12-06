<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';

//! GET reports.php?range=week | month | year
//! GET reports.php?range=custom&from=YYYY-MM-DD&to=YYYY-MM-DD
//! -> the current status, today's numbers, and one row for each day that has a record (reports.js)

require_request_method('GET');

$userId = require_logged_in_user();
$userProfile = load_user_profile($DBConnection, $userId);

$todayDate = get_today_date();

//! the longest custom period (in days)
const MAX_REPORT_DAYS = 366;

// ///////////////////

//! the period: $fromDate .. $toDate (both included)
$reportRange = read_get_choice('range', 'Range', ['week', 'month', 'year', 'custom']);

if ($reportRange === 'custom') {
    $fromDate = read_get_date('from', 'From date');
    $toDate = read_get_date('to', 'To date');

    if ($fromDate > $toDate) {
        send_json_error('The From date must be before the To date');
    }
    if ($toDate > $todayDate) {
        send_json_error('The To date cannot be in the future');
    }

    $periodLength = (new DateTime($fromDate))->diff(new DateTime($toDate))->days + 1;
    if ($periodLength > MAX_REPORT_DAYS) {
        send_json_error('The period can be at most ' . MAX_REPORT_DAYS . ' days');
    }
} else {
    // the last 7 / 30 / 365 days, today included
    $daysBack = ['week' => 6, 'month' => 29, 'year' => 364];
    $toDate = $todayDate;
    $fromDate = date('Y-m-d', strtotime($todayDate . ' -' . $daysBack[$reportRange] . ' days'));
}

// ///////////////////

//! small helper: run a SELECT with (user id, from, to) and return all the rows
function select_user_rows_in_period(mysqli $databaseConnection, string $sqlQuery, int $userId, string $fromDate, string $toDate): array
{
    $selectStatement = mysqli_prepare($databaseConnection, $sqlQuery);
    mysqli_stmt_bind_param($selectStatement, 'iss', $userId, $fromDate, $toDate);
    mysqli_stmt_execute($selectStatement);
    $resultRows = mysqli_fetch_all(mysqli_stmt_get_result($selectStatement), MYSQLI_ASSOC);
    mysqli_stmt_close($selectStatement);

    return $resultRows;
}

// make sure today's exercise count is saved before reading the history
save_today_activity($DBConnection, $userId);

// ///////////////////

//! 1) calories eaten on each day
$consumedByDay = [];
$mealRows = select_user_rows_in_period(
    $DBConnection,
    'SELECT meal_date AS day, SUM(calories) AS consumed FROM meals
     WHERE user_id = ? AND meal_date BETWEEN ? AND ?
     GROUP BY meal_date',
    $userId, $fromDate, $toDate
);
foreach ($mealRows as $mealRow) {
    $consumedByDay[$mealRow['day']] = (int) $mealRow['consumed'];
}

//! 2) steps and exercises on each day
$activityByDay = [];
$activityRows = select_user_rows_in_period(
    $DBConnection,
    'SELECT activity_date AS day, steps, exercises_count FROM daily_activity
     WHERE user_id = ? AND activity_date BETWEEN ? AND ?',
    $userId, $fromDate, $toDate
);
foreach ($activityRows as $activityRow) {
    $activityByDay[$activityRow['day']] = [
        'steps'           => (int) $activityRow['steps'],
        'exercises_count' => (int) $activityRow['exercises_count'],
    ];
}

//! 3) the weights saved in the period
$weightByDay = [];
$weightRows = select_user_rows_in_period(
    $DBConnection,
    'SELECT recorded_on AS day, weight_kg FROM weight_history
     WHERE user_id = ? AND recorded_on BETWEEN ? AND ?',
    $userId, $fromDate, $toDate
);
foreach ($weightRows as $weightRow) {
    $weightByDay[$weightRow['day']] = (float) $weightRow['weight_kg'];
}

//! the last weight saved BEFORE the period (the weight on the first days of the period)
$lastWeightStatement = mysqli_prepare(
    $DBConnection,
    'SELECT weight_kg FROM weight_history
     WHERE user_id = ? AND recorded_on < ?
     ORDER BY recorded_on DESC LIMIT 1'
);
mysqli_stmt_bind_param($lastWeightStatement, 'is', $userId, $fromDate);
mysqli_stmt_execute($lastWeightStatement);
$lastWeightRow = mysqli_fetch_assoc(mysqli_stmt_get_result($lastWeightStatement));
mysqli_stmt_close($lastWeightStatement);

$currentWeight = null;
if ($lastWeightRow !== null) {
    $currentWeight = (float) $lastWeightRow['weight_kg'];
}

// ///////////////////

//! one row for each day that has a record (a meal, an activity, or a weight), oldest first
$dailyRows = [];
$dayDate = $fromDate;

while ($dayDate <= $toDate) {
    // the weight stays the same until a new weight is saved
    if (isset($weightByDay[$dayDate])) {
        $currentWeight = $weightByDay[$dayDate];
    }

    $hasRecord = isset($consumedByDay[$dayDate]) || isset($activityByDay[$dayDate]) || isset($weightByDay[$dayDate]);

    if ($hasRecord) {
        $daySteps = 0;
        $dayExercises = 0;
        if (isset($activityByDay[$dayDate])) {
            $daySteps = $activityByDay[$dayDate]['steps'];
            $dayExercises = $activityByDay[$dayDate]['exercises_count'];
        }

        $dailyRows[] = [
            'date'     => $dayDate,
            'weight'   => $currentWeight ?? $userProfile['weight_kg'],
            'consumed' => $consumedByDay[$dayDate] ?? 0,
            'burned'   => calculate_calories_burned($dayExercises, $daySteps),
            'steps'    => $daySteps,
        ];
    }

    $dayDate = date('Y-m-d', strtotime($dayDate . ' +1 day'));
}

// ///////////////////

//! today's numbers (always today, whatever the period is)
$todayActivity = load_today_activity($DBConnection, $userId);

$sumTodayStatement = mysqli_prepare(
    $DBConnection,
    'SELECT COALESCE(SUM(calories), 0) AS consumed FROM meals WHERE user_id = ? AND meal_date = ?'
);
mysqli_stmt_bind_param($sumTodayStatement, 'is', $userId, $todayDate);
mysqli_stmt_execute($sumTodayStatement);
$todayConsumedRow = mysqli_fetch_assoc(mysqli_stmt_get_result($sumTodayStatement));
mysqli_stmt_close($sumTodayStatement);

// ///////////////////

//! the current status card
$bodyNumbers = calculate_body_numbers($userProfile);

send_json_response([
    'status' => [
        'weight' => $userProfile['weight_kg'],
        'height' => $userProfile['height_cm'],
        'bmi'    => $bodyNumbers['bmi'],
        'smm'    => $bodyNumbers['muscle_mass'],
        'pbf'    => $bodyNumbers['pbf'],
        'bfm'    => $bodyNumbers['fat_mass'],
    ],
    'today'  => [
        'consumed' => (int) $todayConsumedRow['consumed'],
        'burned'   => calculate_calories_burned($todayActivity['exercises_count'], $todayActivity['steps']),
    ],
    'steps'  => [
        'today' => $todayActivity['steps'],
        'goal'  => $userProfile['steps_goal'],
    ],
    'daily'  => $dailyRows,
]);
