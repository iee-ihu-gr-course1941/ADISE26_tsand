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

function delete_auth_session(string $token): void
{
    delete_session($token);
}

function check_session_service(string $token): ?int
{
    return check_session_model($token);
}
