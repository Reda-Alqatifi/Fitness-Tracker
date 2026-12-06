<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/auth.php';

//! POST logout.php -> ends the session (main.js then goes to the welcome page)

require_request_method('POST');

log_out_user();

send_json_response(['message' => 'Logged out successfully']);
