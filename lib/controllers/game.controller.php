<?php

require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../services/game.service.php';

function handle_get_games_controller(string $method, array $input): never
{
    if ($method !== 'GET') send_error('Method not allowed', 405);

    send_json(handle_get_games_service(), 200);
}
