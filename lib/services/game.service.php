<?php

require_once __DIR__ . '/../models/game.model.php';
require_once __DIR__ . '/rules.service.php';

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

function handle_reserve_seat_service(int $game_id, int $user_id): array
{
    global $mysqli;

    $mysqli->begin_transaction();

    try {
        $game = lock_game_model($game_id);

        if ($game === null) {
            $mysqli->rollback();
            return ['error' => 'Game not found', 'code' => 404];
        }

        $players = get_game_seats_model($game_id);
        $seat = 1;

        foreach ($players as $player) {
            $occupied_seat = (int) $player['seat'];

            if ((int) $player['user_id'] === $user_id) {
                $mysqli->commit();
                return [
                    'game_id' => $game_id,
                    'seat' => $occupied_seat,
                    'started_at' => $game['started_at'],
                ];
            }

            if ($occupied_seat === 1) $seat = 2;
        }

        if ($game['started_at'] !== null || $game['ended_at'] !== null || count($players) >= 2) {
            $mysqli->rollback();
            return ['error' => 'Game is full or closed', 'code' => 409];
        }

        $pawn_row = $seat === 1 ? 8 : 0;
        $started_at = count($players) === 1 ? gmdate('Y-m-d H:i:s') : null;
        $expires_at = $started_at ? gmdate('Y-m-d H:i:s', strtotime($started_at . ' UTC +1 hour')) : null;
        $turn_seat = $started_at ? random_int(1, 2) : 1;

        insert_game_player_model($game_id, $seat, $user_id, $pawn_row, 4, 10);
        update_game_after_seating_model($game_id, $started_at, $expires_at, $turn_seat);

        $mysqli->commit();

        return [
            'game_id' => $game_id,
            'seat' => $seat,
            'started_at' => $started_at,
        ];
    } catch (Throwable $e) {
        $mysqli->rollback();
        throw $e;
    }
}

function handle_get_game_info_service(int $game_id, ?int $viewer_id = null): array
{
    global $mysqli;

    $mysqli->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
    $mysqli->begin_transaction();

    try {
        $game = get_game_info_model($game_id);

        if ($game !== null) {
            $game['walls'] = get_game_walls_model($game_id);
        }

        $mysqli->commit();
    } catch (Throwable $e) {
        $mysqli->rollback();
        throw $e;
    }

    if ($game === null) {
        return ['error' => 'Game not found', 'code' => 404];
    }

    $me = null;
    $other = null;

    foreach ($game['players'] as $player) {
        if ((int) $player['user_id'] === $viewer_id) $me = $player;
        else $other = $player;
    }

    $game['viewer_seat'] = $me === null ? null : (int) $me['seat'];

    $game['can_join'] = $viewer_id !== null
        && $me === null
        && $game['started_at'] === null
        && $game['ended_at'] === null
        && count($game['players']) < 2;

    $game['can_move'] = $me !== null
        && $other !== null
        && $game['started_at'] !== null
        && $game['ended_at'] === null
        && (int) $game['turn_seat'] === $game['viewer_seat'];

    $game['legal_moves'] = [];

    if ($game['can_move']) {
        $game['legal_moves'] = get_pawn_moves_service(
            $game['walls'],
            (int) $me['pawn_row'],
            (int) $me['pawn_col'],
            (int) $other['pawn_row'],
            (int) $other['pawn_col']
        );
    }

    return $game;
}

function handle_move_pawn_service(int $game_id, int $user_id, int $row, int $col): array
{
    global $mysqli;

    $mysqli->begin_transaction();

    try {
        $game = lock_game_model($game_id);
        $me = null;
        $other = null;

        foreach (get_game_seats_model($game_id) as $player) {
            if ($player['user_id'] === $user_id) $me = $player;
            else $other = $player;
        }

        $error = match (true) {
            $game === null => ['error' => 'Game not found', 'code' => 404],
            $me === null => ['error' => 'You are not a player in this game', 'code' => 403],
            $game['started_at'] === null => ['error' => 'Game has not started', 'code' => 409],
            $game['ended_at'] !== null => ['error' => 'Game has ended', 'code' => 409],
            $game['turn_seat'] !== $me['seat'] => ['error' => 'Not your turn', 'code' => 409],
            default => null,
        };

        if ($error === null) {
            $walls = get_game_walls_model($game_id);
            $moves = get_pawn_moves_service($walls, $me['pawn_row'], $me['pawn_col'], $other['pawn_row'], $other['pawn_col']);
            if (!in_array([$row, $col], $moves, true)) $error = ['error' => 'Illegal move', 'code' => 400];
        }

        if ($error !== null) {
            $mysqli->rollback();
            return $error;
        }

        $won = $row === get_goal_row_service($me['seat']);
        $turn_seat = $won ? $me['seat'] : $other['seat'];
        $winner = $won ? $user_id : null;

        update_pawn_model($game_id, $me['seat'], $row, $col);
        update_game_after_move_model($game_id, $turn_seat, $winner, $won ? gmdate('Y-m-d H:i:s') : null);

        $mysqli->commit();

        return ['game_id' => $game_id, 'turn_seat' => $turn_seat, 'winner' => $winner];
    } catch (Throwable $e) {
        $mysqli->rollback();
        throw $e;
    }
}

function handle_place_wall_service(int $game_id, int $user_id, int $row, int $col, string $orientation): array
{
    global $mysqli;

    $mysqli->begin_transaction();

    try {
        $game = lock_game_model($game_id);
        $players = get_game_seats_model($game_id);
        $me = null;
        $other = null;

        foreach ($players as $player) {
            if ((int) $player['user_id'] === $user_id) $me = $player;
            else $other = $player;
        }

        $error = match (true) {
            $game === null => ['error' => 'Game not found', 'code' => 404],
            $me === null => ['error' => 'You are not a player in this game', 'code' => 403],
            $game['started_at'] === null => ['error' => 'Game has not started', 'code' => 409],
            $game['ended_at'] !== null => ['error' => 'Game has ended', 'code' => 409],
            $other === null => ['error' => 'Game needs two players', 'code' => 409],
            (int) $game['turn_seat'] !== (int) $me['seat'] => ['error' => 'Not your turn', 'code' => 409],
            (int) $me['walls_left'] === 0 => ['error' => 'You have no walls left', 'code' => 409],
            default => null,
        };

        if ($error !== null) {
            $mysqli->rollback();
            return $error;
        }

        $walls = get_game_walls_model($game_id);

        if (!wall_fits_service($walls, $row, $col, $orientation)) {
            $mysqli->rollback();
            return ['error' => 'The wall does not fit there', 'code' => 400];
        }

        $walls_after_placement = $walls;
        $walls_after_placement[] = [
            'row' => $row,
            'col' => $col,
            'orientation' => $orientation,
        ];

        foreach ($players as $player) {
            $has_path = has_path_to_goal_service(
                $walls_after_placement,
                (int) $player['pawn_row'],
                (int) $player['pawn_col'],
                (int) $player['seat']
            );

            if (!$has_path) {
                $mysqli->rollback();
                return ['error' => 'Both players must still have a path to their goal', 'code' => 400];
            }
        }

        insert_game_wall_model($game_id, $row, $col, $orientation, $user_id);

        if (!decrement_player_walls_model($game_id, (int) $me['seat'])) {
            $mysqli->rollback();
            return ['error' => 'Could not spend a wall', 'code' => 409];
        }

        $turn_seat = (int) $other['seat'];
        update_game_after_move_model($game_id, $turn_seat, null, null);

        $mysqli->commit();

        return ['game_id' => $game_id, 'turn_seat' => $turn_seat];
    } catch (Throwable $e) {
        $mysqli->rollback();
        throw $e;
    }
}

function handle_get_match_history_service(int $user_id): array
{
    $matches = [];

    foreach (get_match_history_model($user_id) as $player) {
        $game_id = (int) $player['game_id'];
        $player_id = (int) $player['user_id'];
        $winner_id = (int) $player['winner_id'];

        $matches[$game_id]['result'] = $winner_id === $user_id ? 'win' : 'loss';

        if ($player_id !== $user_id) {
            $matches[$game_id]['opponent_username'] = $player['username'];
        }

        if ($player_id === $winner_id) {
            $matches[$game_id]['winner_username'] = $player['username'];
        }
    }

    return array_values($matches);
}

function handle_get_scoreboard_service(): array
{
    return handle_get_scoreboard_model();
}
