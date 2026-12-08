<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/pictures.php';

//! POST delete_picture.php -> removes the picture (the page goes back to the first letter of the name)

require_request_method('POST');

$userId = require_logged_in_user();

delete_profile_picture($userId);

send_json_response(['message' => 'Your picture was removed']);
