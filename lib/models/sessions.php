<?php


function insert_session(string $token, int $user_id, int $expires_at): void {
    global $mysqli;

    $token_hash = substr(hash('sha256', $token), 0, 32);
    $expires_at_utc = gmdate('Y-m-d H:i:s', $expires_at);

    $stmt = $mysqli->prepare(
        'INSERT INTO sessions (user_id, token, expires_at) VALUES (?, ?, ?)'
    );
    $stmt->bind_param('iss', $user_id, $token_hash, $expires_at_utc);
    $stmt->execute();
    $stmt->close();
}

