<?php

function create_auth_session(int $user_id): array
{
    $token = bin2hex(random_bytes(32));
    $expires_at = time() + 7 * 24 * 60 * 60;

    insert_session($token, $user_id, $expires_at);

    return ['token' => $token, 'expires_at' => $expires_at];
}

function set_auth_cookie(string $token, int $expires_at): void
{
    $cookie_set = setcookie('quoridor_session', $token, [
        'expires' => $expires_at,
        'path' => dirname($_SERVER['SCRIPT_NAME']),
        'httponly' => true,
        'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
        'samesite' => 'Lax',
    ]);

    if (!$cookie_set) send_error('Could not set session cookie', 500);
}

function require_login(): int
{
    $token = get_auth_token();
    if ($token === null) send_error('Not authenticated', 401);

    try {
        $user_id = check_session_service($token);
    } catch (mysqli_sql_exception $e) {
        error_log('Session lookup failed: ' . $e->getMessage());
        send_error('Could not verify session', 500);
    }

    if ($user_id === null) {
        clear_auth_cookie();
        send_error('Not authenticated', 401);
    }

    return $user_id;
}

function get_auth_token(): ?string
{
    $token = $_COOKIE['quoridor_session'] ?? null;
    if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/D', $token)) {
        return null;
    }

    return $token;
}

function clear_auth_cookie(): void
{
    set_auth_cookie('', time() - 3600);
}

