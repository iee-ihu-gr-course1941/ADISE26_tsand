const GAME_POLL_MS = 1500;
const gameId = new URLSearchParams(location.search).get('id');
const gameQuery = '?id=' + encodeURIComponent(gameId);

let gameTimer = null;
let gameRead = null;
let shownGame = null;
let gameActionPending = false;
let gameControlsPaused = false;
let heldWallOrientation = null;
const wallPreview = $('<span></span>')
    .addClass('board-wall-preview')
    .attr('aria-hidden', 'true');

async function loadGame() {
    if (!gameId) {
        $('#game-status').text('Choose a room from the Lobby.');
        return;
    }

    clearTimeout(gameTimer);
    const loadError = $('#game-load-error');
    gameRead = api('GET', '/games/info' + gameQuery);

    try {
        const game = await gameRead;

        if (!gameActionPending) {
            const changed = shownGame === null
                || game.version !== shownGame.version
                || game.viewer_seat !== shownGame.viewer_seat
                || game.can_join !== shownGame.can_join;

            if (changed) {
                if (!game.can_move || game.viewer_seat !== shownGame?.viewer_seat) {
                    $('#game-move-error').text('');
                }

                showGame(game);
                shownGame = game;
            }

            if (changed || gameControlsPaused) {
                showGameControls(game);
                gameControlsPaused = false;
            }

            if (!loadError.prop('hidden')) {
                loadError.prop('hidden', true);
            }
        }
    } catch (request) {
        if (!gameActionPending) {
            if (shownGame === null) {
                $('#game-status').text('Room unavailable');
            }
            loadError.text(apiError(request)).prop('hidden', false);
        }
    }

    gameRead = null;

    if (!gameActionPending) {
        gameTimer = setTimeout(loadGame, GAME_POLL_MS);
    }
}

function showGame(game) {
    const bottomSeat = game.viewer_seat ?? 2;
    const bottomPlayer = game.players.find((player) => Number(player.seat) === bottomSeat);
    const topPlayer = game.players.find((player) => Number(player.seat) !== bottomSeat);

    $('#game-title').text('Room ' + String(game.id).padStart(2, '0'));
    $('#game-seats').text(game.players.length + '/2 seats');

    showSeat('#game-top-seat', topPlayer);
    showSeat('#game-bottom-seat', bottomPlayer);

    let status = game.players.length === 1 ? 'Waiting for an opponent' : 'Waiting for players';

    if (game.ended_at !== null) {
        const winner = game.players.find((player) =>
            Number(player.user_id) === Number(game.winner)
        );
        status = winner ? winner.username + ' wins!' : 'Game over';
    } else if (game.can_move) {
        status = 'Your turn';
    } else if (game.started_at !== null) {
        const player = game.players.find((player) => Number(player.seat) === Number(game.turn_seat));
        status = player ? player.username + '’s turn' : 'Game in progress';
    }

    $('#game-status').text(status);
    showBoard(game, bottomSeat);
}

function showSeat(selector, player) {
    const label = player ? player.username + ' · ' + player.walls_left + ' walls' : 'Open seat';
    $(selector).text(label);
}

function getBoardSquare(row, col) {
    return $('#game-board .board-square[data-row="' + row + '"][data-col="' + col + '"]');
}

function showBoard(game, bottomSeat) {
    $('#game-board').toggleClass('board-flipped', bottomSeat === 2);
    $('#game-board .board-pawn, #game-board .board-wall').remove();
    $('#game-board .board-legal-move').removeClass('board-legal-move');

    for (const player of game.players) {
        const color = Number(player.seat) === bottomSeat ? 'board-blue' : 'board-orange';
        const pawn = $('<span></span>').addClass('board-pawn ' + color);

        getBoardSquare(player.pawn_row, player.pawn_col).append(pawn);
    }

    for (const wall of game.walls) {
        const owner = game.players.find((player) =>
            Number(player.user_id) === Number(wall.user_id)
        );

        const marker = $('<span></span>').addClass('board-wall board-wall-' + wall.orientation);

        if (owner) {
            const color = Number(owner.seat) === bottomSeat ? 'board-blue' : 'board-orange';
            marker.addClass(color);
        }

        getBoardSquare(wall.row, wall.col).append(marker);
    }

    for (const [row, col] of game.legal_moves) {
        getBoardSquare(row, col).addClass('board-legal-move');
    }
}

function setHeldWall(orientation) {
    heldWallOrientation = orientation;
    wallPreview.detach();
    $('#wall-controls button').removeClass('active').attr('aria-pressed', 'false');

    if (orientation !== null) {
        $('#wall-controls [data-orientation="' + orientation + '"]')
            .addClass('active')
            .attr('aria-pressed', 'true');
    }
}

function pickUpWall(event) {
    if (gameControlsPaused || event.currentTarget.disabled) return;

    const orientation = $(event.currentTarget).attr('data-orientation');
    setHeldWall(heldWallOrientation === orientation ? null : orientation);
}

function getClosestWallAnchor(clientX, clientY) {
    const first = getBoardSquare(0, 0)[0].getBoundingClientRect();
    const last = getBoardSquare(8, 8)[0].getBoundingClientRect();

    const firstX = (first.left + first.right) / 2;
    const firstY = (first.top + first.bottom) / 2;
    const columnStep = ((last.left + last.right) / 2 - firstX) / 8;
    const rowStep = ((last.top + last.bottom) / 2 - firstY) / 8;

    const pointerCol = (clientX - firstX) / columnStep;
    const pointerRow = (clientY - firstY) / rowStep;

    const col = Math.round(pointerCol - 0.5);
    const row = Math.round(pointerRow - 0.5);

    if (row < 0 || row > 7 || col < 0 || col > 7) return null;

    const distance = Math.hypot(pointerCol - (col + 0.5), pointerRow - (row + 0.5));
    if (distance > 0.5) return null;

    return { row: row, col: col };
}

function showWallPreview(event) {
    if (heldWallOrientation === null || gameControlsPaused) return;

    const anchor = getClosestWallAnchor(event.clientX, event.clientY);

    if (anchor === null) {
        wallPreview.detach();
        return;
    }

    const square = getBoardSquare(anchor.row, anchor.col);
    if (wallPreview.parent()[0] === square[0]) return;

    wallPreview.removeClass('board-wall-h board-wall-v')
        .addClass('board-wall-' + heldWallOrientation);

    square.append(wallPreview);
}

function showGameControls(game) {
    $('#game-board .board-square').prop('disabled', !game.can_move);
    $('#join-game').prop('disabled', !game.can_join).prop('hidden', !game.can_join);

    const player = game.players.find((player) => Number(player.seat) === game.viewer_seat);
    const canPickWall = game.can_move && Number(player?.walls_left) > 0;

    $('#wall-controls').prop('hidden', !canPickWall);
    $('#wall-controls button').prop('disabled', !canPickWall);

    if (!canPickWall) setHeldWall(null);
}

function pauseGameControls() {
    gameActionPending = true;
    gameControlsPaused = true;
    clearTimeout(gameTimer);
    $('#game-board .board-square, #join-game, #wall-controls button').prop('disabled', true);
}

async function refreshAfterGameAction() {
    // Let an earlier poll finish before reading the result of the action.
    if (gameRead !== null) {
        await gameRead.catch(() => undefined);
    }

    gameActionPending = false;
    await loadGame();
}

async function joinGame() {
    if (gameControlsPaused || !shownGame?.can_join) return;

    $('#message').text('');
    pauseGameControls();

    try {
        await api('POST', '/games/seat' + gameQuery);
    } catch (request) {
        $('#message').text(apiError(request));
    }

    await refreshAfterGameAction();
}

async function movePawn(event) {
    if (heldWallOrientation !== null || gameControlsPaused || !shownGame?.can_move) return;
    const square = $(event.currentTarget);
    const row = Number(square.attr('data-row'));
    const col = Number(square.attr('data-col'));

    $('#game-move-error').text('');
    pauseGameControls();

    try {
        await api('POST', '/games/move' + gameQuery, { row: row, col: col });
    } catch (request) {
        const error = apiError(request);
        const message = error === 'Illegal move'
            ? 'That move is invalid. Choose a highlighted square.'
            : error;

        $('#game-move-error').text(message);
    }

    await refreshAfterGameAction();
}

async function dropWall(event) {
    if (heldWallOrientation === null || gameControlsPaused || !shownGame?.can_move) return;

    const anchor = getClosestWallAnchor(event.clientX, event.clientY);
    if (anchor === null) return;

    $('#game-move-error').text('');
    pauseGameControls();

    try {
        await api('POST', '/games/wall' + gameQuery, {
            row: anchor.row,
            col: anchor.col,
            orientation: heldWallOrientation,
        });

        setHeldWall(null);
    } catch (request) {
        $('#game-move-error').text(apiError(request));
    }

    await refreshAfterGameAction();
}

$('#join-game').on('click', joinGame);
$('#game-board .board-square').on('click', movePawn);
$('#wall-controls button').on('click', pickUpWall);
$('#game-board').on('mousemove', showWallPreview);
$('#game-board').on('mouseleave', function () {
    wallPreview.detach();
});
$('#game-board').on('click', dropWall);
loadGame();