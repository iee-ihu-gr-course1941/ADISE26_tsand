async function loadUser() {
    let user = null;
    try {
        user = await api('GET', '/auth/me');
    } catch (request) {
        if (request.status !== 401) $('#message').text(apiError(request));
    }

    $('#username').text(user === null ? '' : user.username);
    $('#user').prop('hidden', user === null);
    $('#guest').prop('hidden', user !== null);
}

async function logout() {
    $('#message').text('');
    try {
        await api('POST', '/auth/logout');
        $(document).trigger('auth:logout');
    } catch (request) {
        $('#message').text(apiError(request));
    }
    await loadUser();
}

$('#logout').on('click', logout);
loadUser();
