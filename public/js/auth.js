// Check if user is logged in, and update the page accordingly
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

async function login() {
    $('#message').text('');
    try {
        await api('POST', '/auth/login', { login: $('#login').val(), password: $('#password').val() });
        $('#password').val('');
        await loadUser();
    } catch (request) {
        $('#message').text(apiError(request));
    }
}

async function register() {
    $('#message').text('');
    try {
        await api('POST', '/auth/register', { login: $('#login').val(), password: $('#password').val() });
        await login(); // register only creates the account
    } catch (request) {
        $('#message').text(apiError(request));
    }
}

async function logout() {
    $('#message').text('');
    try {
        await api('POST', '/auth/logout');
    } catch (request) {
        $('#message').text(apiError(request));
    }
    await loadUser(); // also after an error: the session may have already expired
}

// login.php sends the user back with ?login_error=... when the IHU login fails.
function showSchoolLoginError() {
    const error = new URLSearchParams(location.search).get('login_error');
    if (error === null) return;

    $('#message').text(error === 'denied' ? 'Login was cancelled.' : 'Login failed, please try again.');
    history.replaceState(null, '', location.pathname); // so a refresh doesn't show it again
}

$('#login-form').on('submit', (event) => {
    event.preventDefault();
    login();
});
$('#register').on('click', register);
$('#logout').on('click', logout);
