const LOBBY_POLL_MS = 4000;

let lobbyTimer = null;
let shownGames = null;

async function pollLobby() {
    clearTimeout(lobbyTimer);
    try {
        const games = await api('GET', '/games');
        const json = JSON.stringify(games);
        if (json !== shownGames) {
            shownGames = json;
            showGames(games);
        }
    } catch (request) {
        $('#message').text(apiError(request));
    }
   
    lobbyTimer = setTimeout(pollLobby, LOBBY_POLL_MS);
}

function showGames(games) {
    $('#room-list').empty();
    for (const game of games) {
        const card = $($('#room-template').html().trim());
        const started = game.started_at !== null;

        card.find('.name').text('Room ' + String(game.id).padStart(2, '0'));
        card.find('.seats').text(game.players + '/2 seats');

        let status = 'Empty', color = 'text-body-secondary';
        if (started) { status = 'In game'; color = 'text-warning'; }
        else if (game.players > 0) { status = 'Waiting'; color = 'text-info'; }
        card.find('.status').text(status).addClass(color);

        card.find('.open')
            .attr('href', 'game.html?id=' + game.id)
            .text(started ? 'Spectate' : 'Open')
            .addClass(started ? 'btn-info' : 'btn-outline-light');

        $('#room-list').append(card);
    }
}

async function loadScoreboard() {
    try {
        showScoreboard(await api('GET', '/scoreboard'));
    } catch (request) {
        $('#message').text(apiError(request));
    }
}

function showScoreboard(players) {
    const list = $('#scoreboard-list').empty();

    players.forEach((player, index) => {
        const row = $($('#score-row-template').html().trim());

        row.find('.score-rank').text(index + 1);
        row.find('.score-player').text(player.username);
        row.find('.score-wins').text(player.wins);
        row.find('.score-losses').text(player.losses);
        list.append(row);
    });

    $('#scoreboard').prop('hidden', players.length === 0);
}

loadScoreboard();
pollLobby();
