<?php

function handle_register_model(string $username, string $login, string $password_hash): ?int {
    global $mysqli;

    $stmt = $mysqli->prepare('INSERT INTO users (username, login, password_hash) VALUES (?, ?, ?)');
    $stmt->bind_param('sss', $username, $login, $password_hash);

    try {
        $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) return null;
        throw $e;
    }

    return $mysqli->insert_id;
}

function handle_login_model(string $login): ?array {
    global $mysqli;

    $stmt = $mysqli->prepare('SELECT id, username, login, password_hash FROM users WHERE login = ?');
    $stmt->bind_param('s', $login);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
   
    return $user;
}
