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

$routes = [
    '/v1/auth/register' => 'handle_register',
    '/v1/auth/login' => 'handle_login',
    '/v1/auth/logout' => 'handle_logout',
    '/v1/auth/me' => 'handle_me',
];

$handler = $routes[$path] ?? null;

if ($handler === null) {
    send_error('Not found', 404);
}

$handler($method, $input);