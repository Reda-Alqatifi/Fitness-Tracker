<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/pictures.php';
require __DIR__ . '/../includes/farmulas.php';

//! GET profile.php -> the information of the logged-in user (profile.js)

require_request_method('GET');

$userId = require_logged_in_user();
$userProfile = load_user_profile($DBConnection, $userId);

send_json_response([
    'name'         => $userProfile['name'],
    'gender'       => $userProfile['gender'],
    'birthdate'    => $userProfile['birthdate'],
    'age'          => calculate_age_in_years($userProfile['birthdate']),
    'height'       => $userProfile['height_cm'],
    'weight'       => $userProfile['weight_kg'],
    'targetWeight' => $userProfile['target_weight_kg'],      // null if the user did not choose one
    'goal'         => $userProfile['goal'],
    'activity'     => $userProfile['activity'],
    'created'      => substr($userProfile['created_at'], 0, 10), // only "YYYY-MM-DD"
    'hasPicture'   => find_profile_picture($userId) !== null, // the picture itself comes from picture.php
]);
