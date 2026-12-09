<?php

require_once __DIR__ . '/../models/users.php';
require_once __DIR__ . '/../models/sessions.php';

function register_user(string $login, string $password): ?array
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $id = insert_user($login, $login, $hash); // display name starts as the login
    if ($id === null) return null;

    return ['id' => $id, 'username' => $login, 'login' => $login];
}

function login_user(string $login, string $password): ?array
{
    $user = find_user_for_login($login);
    if ($user === null || $user['password_hash'] === null) return null;

    if (!password_verify($password, $user['password_hash'])) return null;

    return ['id' => $user['id'], 'username' => $user['username'], 'login' => $user['login']];
}

function create_auth_session(int $user_id): array
{
    $token = bin2hex(random_bytes(32));
    $expires_at = time() + 7 * 24 * 60 * 60;

    insert_session($token, $user_id, $expires_at);

    return ['token' => $token, 'expires_at' => $expires_at];
}
