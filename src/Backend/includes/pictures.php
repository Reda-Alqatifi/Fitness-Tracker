<?php

//! to stop a second load
if (defined('PICTURE_HELPERS_LOADED')) {
    return;
}
define('PICTURE_HELPERS_LOADED', true);

//! the profile pictures are saved as files (not in the database): uploads/profile_pictures/<user id>.<extension>
const PROFILE_PICTURES_FOLDER = __DIR__ . '/../uploads/profile_pictures';

//! the biggest picture allowed (2 MB)
const PROFILE_PICTURE_MAX_BYTES = 2 * 1024 * 1024;

//! the allowed picture types, and the extension used to save each one
const PROFILE_PICTURE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];

// ////////////////////////

//! Return the path of the user's picture, or null if the user has no picture.
function find_profile_picture(int $userId): ?string
{
    foreach (PROFILE_PICTURE_TYPES as $extension) {
        $picturePath = PROFILE_PICTURES_FOLDER . '/' . $userId . '.' . $extension;

        if (is_file($picturePath)) {
            return $picturePath;
        }
    }

    return null;
}

// ////////////////////////

//! Delete the user's picture (if there is one).
function delete_profile_picture(int $userId): void
{
    foreach (PROFILE_PICTURE_TYPES as $extension) {
        $picturePath = PROFILE_PICTURES_FOLDER . '/' . $userId . '.' . $extension;

        if (is_file($picturePath)) {
            unlink($picturePath);
        }
    }
}

// ////////////////////////

//! Create the pictures folder the first time.
//! The .htaccess stops Apache from showing the pictures directly (only picture.php shows them, to the logged-in user).
function create_profile_pictures_folder(): void
{
    if (!is_dir(PROFILE_PICTURES_FOLDER)) {
        mkdir(PROFILE_PICTURES_FOLDER, 0755, true);
    }

    $htaccessPath = PROFILE_PICTURES_FOLDER . '/.htaccess';
    if (!is_file($htaccessPath)) {
        file_put_contents($htaccessPath, "Require all denied\n");
    }
}
