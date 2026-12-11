<?php

require_once __DIR__ . '/../models/game.model.php';

function handle_get_games_service(): array
{
    return handle_get_games_model();
}
