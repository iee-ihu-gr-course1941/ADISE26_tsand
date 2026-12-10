<?php


function insert_session_model(string $token, int $user_id, int $expires_at): void
{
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

function handle_logout_model(string $token): void
{
    global $mysqli;

    $token_hash = substr(hash('sha256', $token), 0, 32);

    $stmt = $mysqli->prepare(
        'DELETE FROM sessions WHERE token = ?'
    );
    $stmt->bind_param('s', $token_hash);
    $stmt->execute();
    $stmt->close();
}


function check_session_model(string $token): ?int
{
    global $mysqli;

    $token_hash = substr(hash('sha256', $token), 0, 32);

    $stmt = $mysqli->prepare(
        'SELECT user_id FROM sessions WHERE token = ? AND expires_at > UTC_TIMESTAMP()'
    );
    $stmt->bind_param('s', $token_hash);
    $stmt->execute();
    $result = $stmt->get_result();
    $session = $result->fetch_assoc();
    $stmt->close();

    if ($session === null) return null;

    return (int)$session['user_id'];
}
