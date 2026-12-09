<?php

require_once __DIR__ . '/../lib/utils/dbconnect.php';
require_once __DIR__ . '/../lib/utils/response.php';
require_once __DIR__ . '/../lib/controllers/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim($_SERVER['PATH_INFO'] ?? '', '/');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}

if (preg_match('#^/v1/auth/register$#D', $path)) {
    handle_register($method, $input);
} else {
    send_error('Not found', 404);
}
