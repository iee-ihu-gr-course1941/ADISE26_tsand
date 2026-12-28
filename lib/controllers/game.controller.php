<?php

require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../services/game.service.php';
require_once __DIR__ . '/../utils/auth.util.php';

function handle_get_games_controller(string $method, array $input): never
{
    if ($method !== 'GET') send_error('Method not allowed', 405);

    send_json(handle_get_games_service(), 200);
}

function handle_reserve_seat_controller(string $method, array $input): never
{
    if ($method !== 'POST') send_error('Method not allowed', 405);

    $user = require_login_util();

    if ($user === null) send_error('Not authenticated', 401);

    $game_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($game_id === false || $game_id < 1) send_error('Invalid game ID', 400);
    try {
        $result = handle_reserve_seat_service($game_id, $user);
    } catch (mysqli_sql_exception $e) {
        error_log('Seat reservation failed: ' . $e->getMessage());
        send_error('Could not reserve seat', 500);
    }

    if (isset($result['error'])) send_error($result['error'], $result['code']);

    send_json($result, 200);
}

function handle_get_game_info_controller(string $method, array $input): never
{
    if ($method !== 'GET') send_error('Method not allowed', 405);

    $game_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($game_id === false || $game_id < 1) send_error('Invalid game ID', 400);

    header('Cache-Control: private, no-store');

    try {
        $viewer_id = get_session_user_util();
        $result = handle_get_game_info_service($game_id, $viewer_id);
    } catch (mysqli_sql_exception $e) {
        error_log('Get game info failed: ' . $e->getMessage());
        send_error('Could not retrieve game info', 500);
    }

    if (isset($result['error'])) send_error($result['error'], $result['code']);

    send_json($result, 200);
}

function handle_move_pawn_controller(string $method, array $input): never
{
    if ($method !== 'POST') send_error('Method not allowed', 405);

    $user = require_login_util();

    $game_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($game_id === false || $game_id < 1) send_error('Invalid game ID', 400);

    $row = $input['row'] ?? null;
    $col = $input['col'] ?? null;
    if (!is_int($row) || !is_int($col)) send_error('row and col must be integers', 400);

    try {
        $result = handle_move_pawn_service($game_id, $user, $row, $col);
    } catch (mysqli_sql_exception $e) {
        error_log('Pawn move failed: ' . $e->getMessage());
        send_error('Could not move pawn', 500);
    }

    if (isset($result['error'])) send_error($result['error'], $result['code']);

    send_json($result, 200);
}

function handle_place_wall_controller(string $method, array $input): never
{
    if ($method !== 'POST') send_error('Method not allowed', 405);

    $user_id = require_login_util();

    $game_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($game_id === false || $game_id < 1) send_error('Invalid game ID', 400);

    $row = $input['row'] ?? null;
    $col = $input['col'] ?? null;
    $orientation = $input['orientation'] ?? null;

    if (!is_int($row) || !is_int($col)) send_error('row and col must be integers', 400);
    if ($orientation !== 'h' && $orientation !== 'v') send_error('orientation must be h or v', 400);

    try {
        $result = handle_place_wall_service($game_id, $user_id, $row, $col, $orientation);
    } catch (mysqli_sql_exception $e) {
        error_log('Wall placement failed: ' . $e->getMessage());
        send_error('Could not place wall', 500);
    }

    if (isset($result['error'])) send_error($result['error'], $result['code']);

    send_json($result, 200);
}

function handle_get_match_history_controller(string $method, array $input): never
{
    if ($method !== 'GET') send_error('Method not allowed', 405);

    header('Cache-Control: private, no-store');
    $user_id = require_login_util();

    try {
        $matches = handle_get_match_history_service($user_id);
    } catch (mysqli_sql_exception $e) {
        error_log('Match history read failed: ' . $e->getMessage());
        send_error('Could not load match history', 500);
    }

    send_json($matches, 200);
}

function handle_get_scoreboard_controller(string $method, array $input): never
{
    if ($method !== 'GET') send_error('Method not allowed', 405);

    try {
        $players = handle_get_scoreboard_service();
    } catch (mysqli_sql_exception $e) {
        error_log('Scoreboard read failed: ' . $e->getMessage());
        send_error('Could not load scoreboard', 500);
    }

    send_json($players, 200);
}
