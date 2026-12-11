<?php

require_once __DIR__ . '/../models/game.model.php';

const MIN_WAITING_GAMES = 4;

function handle_get_games_service(): array
{
    $games = handle_get_games_model();
    $waiting = count(array_filter($games, fn($game) => $game['started_at'] === null));
    if ($waiting >= MIN_WAITING_GAMES) return $games;

    for ($i = $waiting; $i < MIN_WAITING_GAMES; $i++) {
        handle_create_game_model();
    }

    return handle_get_games_model();
}
