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

function handle_school_login_controller(string $method, array $query): never
{
    if ($method !== 'GET') send_error('Method not allowed', 405);

    if (!isset($query['code']) && !isset($query['error'])) {
        $state_token = bin2hex(random_bytes(32));
        set_auth_cookie_util($state_token, time() + 600, 'quoridor_oauth_state');
        redirect_util(get_school_login_url_service($state_token));
    }

    $expected_state_token = $_COOKIE['quoridor_oauth_state'] ?? null;
    set_auth_cookie_util('', time() - 3600, 'quoridor_oauth_state');

    if (isset($query['error'])) {
        redirect_util('signin.html?login_error=' . ($query['error'] === 'access_denied' ? 'denied' : 'failed'));
    }

    $state_token = $query['state'] ?? null;
    if (
        !is_string($query['code'])
        || !is_string($state_token)
        || !is_string($expected_state_token)
        || $expected_state_token === ''
        || !hash_equals($expected_state_token, $state_token)
    ) {
        redirect_util('signin.html?login_error=failed');
    }

    $user_id = handle_school_login_service($query['code']);
    if ($user_id === null) redirect_util('signin.html?login_error=failed');

    $session = create_auth_session_service($user_id);
    set_auth_cookie_util($session['token'], $session['expires_at']);

    redirect_util('index.html');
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


function handle_me_controller(string $method, array $input): never
{
    if ($method !== 'GET') send_error('Method not allowed', 405);

    $user_id = require_login_util();
    $user = handle_me_service($user_id);
    if ($user === null) send_error('Not authenticated', 401);

    send_json($user, 200);
}
