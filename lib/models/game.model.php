<?php

function handle_get_games_model(): array
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'SELECT g.id, g.started_at, COUNT(p.seat) AS players
         FROM games g
         LEFT JOIN game_players p ON p.game_id = g.id
         WHERE g.ended_at IS NULL
         GROUP BY g.id
         ORDER BY g.id'
    );
    $stmt->execute();
    $games = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $games;
}

function handle_create_game_model(): void
{
    global $mysqli;

    $mysqli->query('INSERT INTO games () VALUES ()');
}


function lock_game_model(int $game_id): ?array
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'SELECT started_at, ended_at, turn_seat FROM games WHERE id = ? FOR UPDATE'
    );
    $stmt->bind_param('i', $game_id);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $game;
}

function get_game_seats_model(int $game_id): array
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'SELECT seat, user_id, pawn_row, pawn_col, walls_left FROM game_players WHERE game_id = ?'
    );
    $stmt->bind_param('i', $game_id);
    $stmt->execute();
    $players = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $players;
}

function insert_game_player_model(
    int $game_id,
    int $seat,
    int $user_id,
    int $pawn_row,
    int $pawn_col,
    int $walls_left
): void {
    global $mysqli;

    $stmt = $mysqli->prepare(
        'INSERT INTO game_players (game_id, seat, user_id, pawn_row, pawn_col, walls_left)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('iiiiii', $game_id, $seat, $user_id, $pawn_row, $pawn_col, $walls_left);
    $stmt->execute();
    $stmt->close();
}

function update_game_after_seating_model(int $game_id, ?string $started_at, ?string $expires_at, int $turn_seat): void
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'UPDATE games SET started_at = ?, expires_at = ?, turn_seat = ?, version = version + 1 WHERE id = ?'
    );
    $stmt->bind_param('ssii', $started_at, $expires_at, $turn_seat, $game_id);
    $stmt->execute();
    $stmt->close();
}

function get_game_info_model(int $game_id): ?array
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'SELECT g.id, g.started_at, g.ended_at, g.winner, g.turn_seat, g.version, g.expires_at,
                p.seat, p.user_id, u.username, p.pawn_row, p.pawn_col, p.walls_left
         FROM games g
         LEFT JOIN game_players p ON p.game_id = g.id
         LEFT JOIN users u ON u.id = p.user_id
         WHERE g.id = ?
         ORDER BY p.seat'
    );
    $stmt->bind_param('i', $game_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (!$rows) return null;

    $player_keys = array_flip(['seat', 'user_id', 'username', 'pawn_row', 'pawn_col', 'walls_left']);
    $game = array_diff_key($rows[0], $player_keys);
    $game['players'] = [];
    foreach ($rows as $row) {
        if ($row['seat'] === null) continue;
        $game['players'][] = array_intersect_key($row, $player_keys);
    }

    return $game;
}

function get_game_walls_model(int $game_id): array
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'SELECT `row`, col, orientation, user_id FROM game_walls WHERE game_id = ? ORDER BY `row`, col'
    );
    $stmt->bind_param('i', $game_id);
    $stmt->execute();
    $walls = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $walls;
}

function update_pawn_model(int $game_id, int $seat, int $row, int $col): void
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'UPDATE game_players SET pawn_row = ?, pawn_col = ? WHERE game_id = ? AND seat = ?'
    );
    $stmt->bind_param('iiii', $row, $col, $game_id, $seat);
    $stmt->execute();
    $stmt->close();
}

function update_game_after_move_model(int $game_id, int $turn_seat, ?int $winner, ?string $ended_at): void
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'UPDATE games SET turn_seat = ?, winner = ?, ended_at = ?, version = version + 1 WHERE id = ?'
    );
    $stmt->bind_param('iisi', $turn_seat, $winner, $ended_at, $game_id);
    $stmt->execute();
    $stmt->close();
}

function insert_game_wall_model(int $game_id, int $row, int $col, string $orientation, int $user_id): void
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'INSERT INTO game_walls (game_id, `row`, col, orientation, user_id)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('iiisi', $game_id, $row, $col, $orientation, $user_id);
    $stmt->execute();
    $stmt->close();
}

function decrement_player_walls_model(int $game_id, int $seat): bool
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'UPDATE game_players
         SET walls_left = walls_left - 1
         WHERE game_id = ? AND seat = ? AND walls_left > 0'
    );
    $stmt->bind_param('ii', $game_id, $seat);
    $stmt->execute();
    $decremented = $stmt->affected_rows === 1;
    $stmt->close();

    return $decremented;
}

function get_match_history_model(int $user_id): array
{
    global $mysqli;

    $stmt = $mysqli->prepare(
    'SELECT g.id AS game_id, g.winner AS winner_id, p.user_id, u.username
     FROM games g
     JOIN game_players p ON p.game_id = g.id
     JOIN users u ON u.id = p.user_id
     WHERE g.id IN (
         SELECT game_id FROM game_players WHERE user_id = ?
     )
     AND g.ended_at IS NOT NULL
     AND g.winner IS NOT NULL
     ORDER BY g.ended_at DESC, g.id DESC'
);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $matches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $matches;
}

function handle_get_scoreboard_model(): array
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'SELECT u.username,
                COUNT(CASE WHEN g.winner = u.id THEN 1 END) AS wins,
                COUNT(CASE WHEN g.winner <> u.id THEN 1 END) AS losses
         FROM games g
         JOIN game_players p ON p.game_id = g.id
         JOIN users u ON u.id = p.user_id
         WHERE g.winner IS NOT NULL
         GROUP BY u.id, u.username
         ORDER BY wins DESC, losses, u.id
         LIMIT 10'
    );
    $stmt->execute();
    $players = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $players;
}
