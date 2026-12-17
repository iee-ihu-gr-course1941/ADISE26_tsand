<?php

require_once __DIR__ . '/response.php';
require_once __DIR__ . '/../services/auth.service.php';

function set_auth_cookie_util(string $token, int $expires_at, string $name = 'quoridor_session'): void
{
    $cookie_set = setcookie($name, $token, [
        'expires' => $expires_at,
        'path' => dirname($_SERVER['SCRIPT_NAME']),
        'httponly' => true,
        'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
        'samesite' => 'Lax',
    ]);

    if (!$cookie_set) send_error('Could not set cookie', 500);
}

function redirect_util(string $url): never
{
    header('Location: ' . $url, true, 302);
    exit;
}

function require_login_util(): int
{
    $token = get_auth_token_util();
    if ($token === null) send_error('Not authenticated', 401);

    try {
        $user_id = check_session_service($token);
    } catch (mysqli_sql_exception $e) {
        error_log('Session lookup failed: ' . $e->getMessage());
        send_error('Could not verify session', 500);
    }

    if ($user_id === null) {
        clear_auth_cookie_util();
        send_error('Not authenticated', 401);
    }

    return $user_id;
}

function get_auth_token_util(): ?string
{
    $token = $_COOKIE['quoridor_session'] ?? null;
    if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/D', $token)) {
        return null;
    }

    return $token;
}

function clear_auth_cookie_util(): void
{
    set_auth_cookie_util('', time() - 3600);
}

function get_session_user_util(): ?int
{
    $token = get_auth_token_util();
    if ($token === null) return null;

    return check_session_service($token);
}
