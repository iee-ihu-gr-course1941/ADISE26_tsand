<?php

require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../services/auth.service.php';
require_once __DIR__ . '/../utils/auth.util.php';

function handle_register_controller(string $method, array $input): never
{
    if ($method !== 'POST') send_error('Method not allowed', 405);

    $login = $input['login'] ?? null;
    $password = $input['password'] ?? null;
    if (!is_string($login) || !preg_match('/^[A-Za-z0-9_]{3,20}$/D', $login)) {
        send_error('login must be 3-20 letters, digits or _');
    }
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
        send_error('password must be 8-72 characters');
    }

    $user = handle_register_service($login, $password);
    if ($user === null) send_error('login already taken', 409);

    send_json($user, 201);
}

function handle_login_controller(string $method, array $input): never
{
    if ($method !== 'POST') send_error('Method not allowed', 405);

    $login = $input['login'] ?? null;
    $password = $input['password'] ?? null;

    if (!is_string($login) || !is_string($password)) {
        send_error('login and password are required');
    }

    $user = handle_login_service($login, $password);
    if ($user === null) send_error('Invalid login or password', 401);

    $session = create_auth_session_service($user['id']);
    set_auth_cookie_util($session['token'], $session['expires_at']);

    send_json($user, 200);
}

function handle_logout_controller(string $method, array $input): never
{
    if ($method !== 'POST') send_error('Method not allowed', 405);

    $token = get_auth_token_util();
    if ($token === null) send_error('Not authenticated', 401);

    try {
        handle_logout_service($token);
    } catch (mysqli_sql_exception $e) {
        error_log('Logout session delete failed: ' . $e->getMessage());
        send_error('Could not log out', 500);
    }

    clear_auth_cookie_util();
    send_json(['message' => 'Logged out successfully'], 200);
}



// Temporary endpoint for testing authentication
function handle_me_controller(string $method, array $input): never
{
    if ($method !== 'GET') send_error('Method not allowed', 405);

    $user_id = require_login_util();
    send_json(['user_id' => $user_id], 200);
}
