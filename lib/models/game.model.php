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
