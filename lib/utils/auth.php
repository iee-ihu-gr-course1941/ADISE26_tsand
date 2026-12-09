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