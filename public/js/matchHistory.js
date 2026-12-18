let historySignedOut = false;

function showHistorySignIn() {
    historySignedOut = true;
    $('#match-history-list').empty();
    $('#match-history-table').prop('hidden', true);
    $('#match-history-status').text('Sign in to see your match history.');
}

function showMatchHistory(matches) {
    const list = $('#match-history-list').empty();

    for (const match of matches) {
        const row = $($('#match-row-template').html().trim());
        const won = match.result === 'win';

        row.find('.match-result')
            .text(won ? 'Win' : 'Loss')
            .addClass(won ? 'text-success' : 'text-danger');

        row.find('.match-opponent').text(match.opponent_username);
        row.find('.match-winner').text(match.winner_username);
        list.append(row);
    }

    $('#match-history-table').prop('hidden', matches.length === 0);
    $('#match-history-status').text(matches.length === 0 ? 'No finished matches yet.' : '');
}

async function loadMatchHistory() {
    try {
        const matches = await api('GET', '/games/history');
        if (historySignedOut) return;

        showMatchHistory(matches);
    } catch (request) {
        if (historySignedOut) return;

        if (request.status === 401) {
            showHistorySignIn();
            return;
        }

        $('#match-history-status').text('');
        $('#message').text(apiError(request));
    }
}

$(document).on('auth:logout', showHistorySignIn);
loadMatchHistory();