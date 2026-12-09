<?php

function insert_user(string $username, string $login, string $password_hash): ?int {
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
