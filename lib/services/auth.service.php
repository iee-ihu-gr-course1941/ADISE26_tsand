<?php

require_once __DIR__ . '/../models/users.model.php';
require_once __DIR__ . '/../models/sessions.model.php';

function handle_register_service(string $login, string $password): ?array
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $id = handle_register_model($login, $login, $hash); // display name starts as the login
    if ($id === null) return null;

    return ['id' => $id, 'username' => $login, 'login' => $login];
}

function handle_login_service(string $login, string $password): ?array
{
    $user = handle_login_model($login);
    if ($user === null || $user['password_hash'] === null) return null;

    if (!password_verify($password, $user['password_hash'])) return null;

    return ['id' => $user['id'], 'username' => $user['username'], 'login' => $user['login']];
}

function handle_logout_service(string $token): void
{
    handle_logout_model($token);
}

function check_session_service(string $token): ?int
{
    return check_session_model($token);
}

function create_auth_session_service(int $user_id): array
{
    $token = bin2hex(random_bytes(32));
    $expires_at = time() + 7 * 24 * 60 * 60;

    insert_session_model($token, $user_id, $expires_at);

    return ['token' => $token, 'expires_at' => $expires_at];
}
