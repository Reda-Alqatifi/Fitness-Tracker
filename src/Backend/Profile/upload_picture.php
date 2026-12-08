<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/pictures.php';

//! POST upload_picture.php -> picture (a file: JPG, PNG, GIF or WEBP, max 2 MB)

require_request_method('POST');

$userId = require_logged_in_user();

// ///////////////////

//! check the upload
// (if the file is bigger than PHP's post_max_size, $_FILES is empty, so it ends here too)
if (!isset($_FILES['picture']) || !is_array($_FILES['picture']) || !is_string($_FILES['picture']['tmp_name'])) {
    send_json_error('Please choose a picture');
}

$uploadedPicture = $_FILES['picture'];

if ($uploadedPicture['error'] === UPLOAD_ERR_INI_SIZE || $uploadedPicture['error'] === UPLOAD_ERR_FORM_SIZE) {
    send_json_error('The picture is too big (max 2 MB)');
}
if ($uploadedPicture['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($uploadedPicture['tmp_name'])) {
    send_json_error('The picture could not be uploaded, please try again');
}
if ($uploadedPicture['size'] > PROFILE_PICTURE_MAX_BYTES) {
    send_json_error('The picture is too big (max 2 MB)');
}

//! read the real type from the file itself (NOT from its name, which can be anything)
$pictureInfo = @getimagesize($uploadedPicture['tmp_name']);

if ($pictureInfo === false || !isset(PROFILE_PICTURE_TYPES[$pictureInfo['mime']])) {
    send_json_error('The picture must be JPG, PNG, GIF or WEBP');
}

// ///////////////////

//! save it as <user id>.<extension>, and remove the old picture first (it may have another extension)
create_profile_pictures_folder();
delete_profile_picture($userId);

$pictureExtension = PROFILE_PICTURE_TYPES[$pictureInfo['mime']];
$picturePath = PROFILE_PICTURES_FOLDER . '/' . $userId . '.' . $pictureExtension;

if (!move_uploaded_file($uploadedPicture['tmp_name'], $picturePath)) {
    send_json_error('The picture could not be saved, please try again later', 500);
}

send_json_response(['message' => 'Your picture was saved']);
