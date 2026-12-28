<?php

require_once __DIR__ . '/../lib/utils/dbconnect.php';
require_once __DIR__ . '/../lib/utils/response.php';
require_once __DIR__ . '/../lib/controllers/auth.controller.php';
require_once __DIR__ . '/../lib/controllers/game.controller.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim($_SERVER['PATH_INFO'] ?? '', '/');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}


$routes = [
    '/v1/auth/register' => 'handle_register_controller',
    '/v1/auth/login' => 'handle_login_controller',
    '/v1/auth/logout' => 'handle_logout_controller',
    '/v1/auth/me' => 'handle_me_controller',
    '/v1/games' => 'handle_get_games_controller',
    '/v1/games/seat' => 'handle_reserve_seat_controller',
    '/v1/games/info' => 'handle_get_game_info_controller',
    '/v1/games/move' => 'handle_move_pawn_controller',
    '/v1/games/wall' => 'handle_place_wall_controller',
    '/v1/games/history' => 'handle_get_match_history_controller',
    '/v1/scoreboard' => 'handle_get_scoreboard_controller',
];



$handler = $routes[$path] ?? null;

if ($handler === null) {
    send_error('Not found', 404);
}
$handler($method, $input);
