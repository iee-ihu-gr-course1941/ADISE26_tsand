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


function lock_game_for_seating_model(int $game_id): ?array
{
    global $mysqli;

    $stmt = $mysqli->prepare(
        'SELECT started_at, ended_at FROM games WHERE id = ? FOR UPDATE'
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
        'SELECT seat, user_id FROM game_players WHERE game_id = ?'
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
        'SELECT g.id, g.started_at, g.ended_at, g.turn_seat, g.version, g.expires_at,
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