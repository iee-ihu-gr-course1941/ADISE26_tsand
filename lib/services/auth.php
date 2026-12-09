<?php

require_once __DIR__ . '/../models/users.php';

function register_user(string $login, string $password): ?array {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $id = insert_user($login, $login, $hash); // display name starts as the login
    if ($id === null) return null;

    return ['id' => $id, 'username' => $login, 'login' => $login];
}
