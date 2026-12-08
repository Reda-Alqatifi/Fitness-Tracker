<?php

//! Reports page data of the logged-in user.
//! GET reports.php?range=week|month|year|custom   (custom also needs &from=YYYY-MM-DD&to=YYYY-MM-DD)
//! Answers with (the names reports.js reads):
//!   status: weight, height, bmi, smm, pbf, bfm
//!   today:  consumed, burned
//!   steps:  today, goal
//!   daily:  [ { date, weight, consumed, burned, steps }, ... ]  (oldest first)

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/farmulas.php';

//! the longest period we answer (one year, 366 for a leap year)
const REPORT_MAXIMUM_DAYS = 366;

//! periods longer than this are grouped by month (so "Last Year" has 12 bars, not 365)
const REPORT_DAYS_BEFORE_MONTHLY = 62;

// ////////////////////////////

//! Number of days from $fromDate to $toDate, both included (same day = 1).
function count_days_in_period(string $fromDate, string $toDate): int
{
    $fromObject = new DateTime($fromDate);
    $toObject = new DateTime($toDate);

    return (int) $fromObject->diff($toObject)->days + 1;
}

//! Turn the chosen range into [fromDate, toDate] ("YYYY-MM-DD"), or stop with 400.
//! week = the last 7 days, month = the last 30 days, year = the last 365 days (all end today).
function get_report_period(string $range, string $todayDate): array
{
    if ($range === 'custom') {
        $fromDate = read_get_date('from', 'From date');
        $toDate = read_get_date('to', 'To date');

        if ($fromDate > $toDate) {
            send_json_error('From date must be before To date');
        }
        if ($toDate > $todayDate) {
            send_json_error('To date cannot be in the future');
        }
        if (count_days_in_period($fromDate, $toDate) > REPORT_MAXIMUM_DAYS) {
            send_json_error('The period can be at most ' . REPORT_MAXIMUM_DAYS . ' days');
        }

        return [$fromDate, $toDate];
    }

    // how many days to go back (today is the last day of the period)
    $daysBack = [
        'week'  => 6,
        'month' => 29,
        'year'  => 364,
    ];

    $fromObject = new DateTime($todayDate);
    $fromObject->modify('-' . $daysBack[$range] . ' days');

    return [$fromObject->format('Y-m-d'), $todayDate];
}

// ////////////////////////////

//! Calories eaten on each day of the period. Returns [ "YYYY-MM-DD" => int ] (days with no meals are missing).
function load_consumed_calories_by_day(mysqli $databaseConnection, int $userId, string $fromDate, string $toDate): array
{
    $selectMealsStatement = mysqli_prepare(
        $databaseConnection,
        'SELECT meal_date, SUM(calories) AS consumed_total
         FROM meals
         WHERE user_id = ? AND meal_date BETWEEN ? AND ?
         GROUP BY meal_date'
    );
    mysqli_stmt_bind_param($selectMealsStatement, 'iss', $userId, $fromDate, $toDate);
    mysqli_stmt_execute($selectMealsStatement);
    $mealsResult = mysqli_stmt_get_result($selectMealsStatement);

    $consumedByDay = [];
    while ($mealRow = mysqli_fetch_assoc($mealsResult)) {
        $consumedByDay[$mealRow['meal_date']] = (int) $mealRow['consumed_total'];
    }
    mysqli_stmt_close($selectMealsStatement);

    return $consumedByDay;
}

//! Steps and exercise count of each day of the period.
//! Returns [ "YYYY-MM-DD" => ['steps' => int, 'exercises_count' => int] ] (days with no row are missing).
function load_activity_by_day(mysqli $databaseConnection, int $userId, string $fromDate, string $toDate): array
{
    $selectActivityStatement = mysqli_prepare(
        $databaseConnection,
        'SELECT activity_date, steps, exercises_count
         FROM daily_activity
         WHERE user_id = ? AND activity_date BETWEEN ? AND ?'
    );
    mysqli_stmt_bind_param($selectActivityStatement, 'iss', $userId, $fromDate, $toDate);
    mysqli_stmt_execute($selectActivityStatement);
    $activityResult = mysqli_stmt_get_result($selectActivityStatement);

    $activityByDay = [];
    while ($activityRow = mysqli_fetch_assoc($activityResult)) {
        $activityByDay[$activityRow['activity_date']] = [
            'steps'           => (int) $activityRow['steps'],
            'exercises_count' => (int) $activityRow['exercises_count'],
        ];
    }
    mysqli_stmt_close($selectActivityStatement);

    return $activityByDay;
}

//! Saved weights inside the period. Returns [ "YYYY-MM-DD" => float ] (days with no weight are missing).
function load_weights_by_day(mysqli $databaseConnection, int $userId, string $fromDate, string $toDate): array
{
    $selectWeightsStatement = mysqli_prepare(
        $databaseConnection,
        'SELECT recorded_on, weight_kg
         FROM weight_history
         WHERE user_id = ? AND recorded_on BETWEEN ? AND ?'
    );
    mysqli_stmt_bind_param($selectWeightsStatement, 'iss', $userId, $fromDate, $toDate);
    mysqli_stmt_execute($selectWeightsStatement);
    $weightsResult = mysqli_stmt_get_result($selectWeightsStatement);

    $weightsByDay = [];
    while ($weightRow = mysqli_fetch_assoc($weightsResult)) {
        // DECIMAL comes back as text
        $weightsByDay[$weightRow['recorded_on']] = (float) $weightRow['weight_kg'];
    }
    mysqli_stmt_close($selectWeightsStatement);

    return $weightsByDay;
}

//! The last weight saved BEFORE the period starts (so the first days are not empty), or null.
function load_last_weight_before(mysqli $databaseConnection, int $userId, string $fromDate): ?float
{
    $selectWeightStatement = mysqli_prepare(
        $databaseConnection,
        'SELECT weight_kg
         FROM weight_history
         WHERE user_id = ? AND recorded_on < ?
         ORDER BY recorded_on DESC
         LIMIT 1'
    );
    mysqli_stmt_bind_param($selectWeightStatement, 'is', $userId, $fromDate);
    mysqli_stmt_execute($selectWeightStatement);
    $weightRow = mysqli_fetch_assoc(mysqli_stmt_get_result($selectWeightStatement));
    mysqli_stmt_close($selectWeightStatement);

    if ($weightRow === null) {
        return null;
    }

    return (float) $weightRow['weight_kg'];
}

// ////////////////////////////

//! One row for EVERY day of the period (days with no data have 0), oldest first.
//! The weight of a day with no saved weight is the last weight before it (null if there is none yet).
function build_daily_rows(
    string $fromDate,
    string $toDate,
    array $consumedByDay,
    array $activityByDay,
    array $weightsByDay,
    ?float $startingWeight
): array {
    $dailyRows = [];
    $lastKnownWeight = $startingWeight;

    $dayObject = new DateTime($fromDate);
    $lastDayObject = new DateTime($toDate);

    while ($dayObject <= $lastDayObject) {
        $dayDate = $dayObject->format('Y-m-d');

        if (isset($weightsByDay[$dayDate])) {
            $lastKnownWeight = $weightsByDay[$dayDate];
        }

        $stepsCount = 0;
        $exercisesCount = 0;
        if (isset($activityByDay[$dayDate])) {
            $stepsCount = $activityByDay[$dayDate]['steps'];
            $exercisesCount = $activityByDay[$dayDate]['exercises_count'];
        }

        $consumedCalories = 0;
        if (isset($consumedByDay[$dayDate])) {
            $consumedCalories = $consumedByDay[$dayDate];
        }

        $dailyRows[] = [
            'date'     => $dayDate,
            'weight'   => $lastKnownWeight === null ? null : round($lastKnownWeight, 1),
            'consumed' => $consumedCalories,
            'burned'   => calculate_calories_burned($exercisesCount, $stepsCount),
            'steps'    => $stepsCount,
        ];

        $dayObject->modify('+1 day');
    }

    return $dailyRows;
}

//! Group the daily rows by month (date becomes "YYYY-MM").
//! consumed, burned and steps are the month totals, weight is the last weight of the month.
function group_rows_by_month(array $dailyRows): array
{
    $monthlyRows = [];

    foreach ($dailyRows as $dayRow) {
        $monthKey = substr($dayRow['date'], 0, 7);

        if (!isset($monthlyRows[$monthKey])) {
            $monthlyRows[$monthKey] = [
                'date'     => $monthKey,
                'weight'   => null,
                'consumed' => 0,
                'burned'   => 0,
                'steps'    => 0,
            ];
        }

        $monthlyRows[$monthKey]['consumed'] += $dayRow['consumed'];
        $monthlyRows[$monthKey]['burned'] += $dayRow['burned'];
        $monthlyRows[$monthKey]['steps'] += $dayRow['steps'];

        // the rows are oldest first, so the last weight that is not null wins
        if ($dayRow['weight'] !== null) {
            $monthlyRows[$monthKey]['weight'] = $dayRow['weight'];
        }
    }

    // array_values: send a JSON list, not an object with "YYYY-MM" keys
    return array_values($monthlyRows);
}

// ////////////////////////////
//! the request
// ////////////////////////////

require_request_method('GET');
$userId = require_logged_in_user();

$range = read_get_choice('range', 'Range', ['week', 'month', 'year', 'custom']);
$todayDate = get_today_date();
[$fromDate, $toDate] = get_report_period($range, $todayDate);

try {
    // stops with 401 if the account no longer exists
    $userProfile = load_user_profile($DBConnection, $userId);

    // ! current status card
    $bodyNumbers = calculate_body_numbers($userProfile);
    $currentStatus = [
        'weight' => round($userProfile['weight_kg'], 1),
        'height' => round($userProfile['height_cm'], 1),
        'bmi'    => $bodyNumbers['bmi'],
        'smm'    => $bodyNumbers['muscle_mass'],
        'pbf'    => $bodyNumbers['pbf'],
        'bfm'    => $bodyNumbers['fat_mass'],
    ];

    // ! today (save today's exercise count first, so it is up to date)
    save_today_activity($DBConnection, $userId);
    $todayActivity = load_today_activity($DBConnection, $userId);

    $todayConsumedByDay = load_consumed_calories_by_day($DBConnection, $userId, $todayDate, $todayDate);
    $todayConsumed = 0;
    if (isset($todayConsumedByDay[$todayDate])) {
        $todayConsumed = $todayConsumedByDay[$todayDate];
    }

    $todaySummary = [
        'consumed' => $todayConsumed,
        'burned'   => calculate_calories_burned($todayActivity['exercises_count'], $todayActivity['steps']),
    ];

    $stepsSummary = [
        'today' => $todayActivity['steps'],
        'goal'  => $userProfile['steps_goal'],
    ];

    // ! the chosen period (charts + table)
    $dailyRows = build_daily_rows(
        $fromDate,
        $toDate,
        load_consumed_calories_by_day($DBConnection, $userId, $fromDate, $toDate),
        load_activity_by_day($DBConnection, $userId, $fromDate, $toDate),
        load_weights_by_day($DBConnection, $userId, $fromDate, $toDate),
        load_last_weight_before($DBConnection, $userId, $fromDate)
    );

    if (count($dailyRows) > REPORT_DAYS_BEFORE_MONTHLY) {
        $dailyRows = group_rows_by_month($dailyRows);
    }
} catch (Throwable $caughtException) {
    handle_server_error($caughtException);
}

send_json_response([
    'status' => $currentStatus,
    'today'  => $todaySummary,
    'steps'  => $stepsSummary,
    'daily'  => $dailyRows,
]);
