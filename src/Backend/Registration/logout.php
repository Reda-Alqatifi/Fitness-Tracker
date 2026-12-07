<?php

require __DIR__ . '/../includes/response.php';
require __DIR__ . '/../includes/auth.php';

require_request_method('POST');

log_out_user();

send_json_response(['message' => 'Signed out']);
