<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/pictures.php';

//! GET picture.php -> the picture of the logged-in user (the image itself, not JSON)
//! 404 if the user has no picture (then the page shows the first letter of the name)

require_request_method('GET');

$userId = require_logged_in_user();

$picturePath = find_profile_picture($userId);

if ($picturePath === null) {
    send_json_error('No profile picture', 404);
}

//! the type comes from the extension the picture was saved with (upload_picture.php)
$pictureExtension = pathinfo($picturePath, PATHINFO_EXTENSION);
$pictureType = array_search($pictureExtension, PROFILE_PICTURE_TYPES, true);

header('Content-Type: ' . $pictureType);
header('Content-Length: ' . filesize($picturePath));
// always ask the server again, so a new picture shows right away
header('Cache-Control: no-cache, private');

readfile($picturePath);
exit;
