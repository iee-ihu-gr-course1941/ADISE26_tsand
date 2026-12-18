<?php

const BOARD_SIZE = 9;

function get_goal_row_service(int $seat): int
{
    return $seat === 1 ? 0 : BOARD_SIZE - 1;
}

// a walls c,r is the top left position
// "h" (horizontal)      "v" (vertical)
// (3,4)   (3,5)         (3,4) | (3,5)
// =======+=======             +
// (4,4)   (4,5)         (4,4) | (4,5)
function can_step_service(array $walls, int $row, int $col, int $d_row, int $d_col): bool
{
    $to_row = $row + $d_row;
    $to_col = $col + $d_col;
    if (min($to_row, $to_col) < 0 || max($to_row, $to_col) >= BOARD_SIZE) return false;

    foreach ($walls as $wall) {
        if ($d_row !== 0) { // moving up/down
            if (
                $wall['orientation'] === 'h'
                && ($col === $wall['col'] || $col === $wall['col'] + 1) // on walls columns
                && (
                    ($row === $wall['row'] && $to_row === $wall['row'] + 1) // moving down
                    || ($row === $wall['row'] + 1 && $to_row === $wall['row']) // moving up
                )
            ) {
                return false;
            }
        } else { // moving left/right
            if (
                $wall['orientation'] === 'v'
                && ($row === $wall['row'] || $row === $wall['row'] + 1) // we are on walls rows
                && (
                    ($col === $wall['col'] && $to_col === $wall['col'] + 1) // move right
                    || ($col === $wall['col'] + 1 && $to_col === $wall['col']) // move left
                )
            ) {
                return false;
            }
        }
    }

    return true;
}

function get_pawn_moves_service(array $walls, int $row, int $col, int $other_row, int $other_col): array
{
    $moves = [];

    foreach ([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$d_row, $d_col]) {
        if (!can_step_service($walls, $row, $col, $d_row, $d_col)) continue; // skip pair that is not valid

        if ($row + $d_row !== $other_row || $col + $d_col !== $other_col) {
            $moves[] = [$row + $d_row, $col + $d_col];
        } elseif (can_step_service($walls, $other_row, $other_col, $d_row, $d_col)) {
            $moves[] = [$other_row + $d_row, $other_col + $d_col]; // jump over the other player
        } else {
            // diagonal, swap col and row
            foreach ([[$d_col, $d_row], [-$d_col, -$d_row]] as [$side_row, $side_col]) {
                if (can_step_service($walls, $other_row, $other_col, $side_row, $side_col)) {
                    $moves[] = [$other_row + $side_row, $other_col + $side_col];
                }
            }
        }
    }

    return $moves;
}

function has_path_to_goal_service(array $walls, int $start_row, int $start_col, int $seat): bool
{
    $goal_row = get_goal_row_service($seat);

    $squares_to_check = [[$start_row, $start_col]];
    $visited = [];
    $visited[$start_row][$start_col] = true;

    while ($squares_to_check !== []) {
        [$row, $col] = array_shift($squares_to_check);

        if ($row === $goal_row) return true;

        foreach ([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$d_row, $d_col]) {
            if (!can_step_service($walls, $row, $col, $d_row, $d_col)) continue;

            $to_row = $row + $d_row;
            $to_col = $col + $d_col;

            if (isset($visited[$to_row][$to_col])) continue;

            $visited[$to_row][$to_col] = true;
            $squares_to_check[] = [$to_row, $to_col];
        }
    }

    return false;
}

function wall_fits_service(array $walls, int $row, int $col, string $orientation): bool
{
    $last_anchor = BOARD_SIZE - 2;

    if (min($row, $col) < 0 || max($row, $col) > $last_anchor) return false;
    if ($orientation !== 'h' && $orientation !== 'v') return false;

    foreach ($walls as $wall) {
        $wall_row = (int) $wall['row'];
        $wall_col = (int) $wall['col'];

        if ($row === $wall_row && $col === $wall_col) return false;

        if ($orientation !== $wall['orientation']) continue;

        if (
            $orientation === 'h'
            && $row === $wall_row
            && abs($col - $wall_col) === 1
        ) {
            return false;
        }

        if (
            $orientation === 'v'
            && $col === $wall_col
            && abs($row - $wall_row) === 1
        ) {
            return false;
        }
    }

    return true;
}


