async function login() {
    $('#message').text('');
    try {
        await api('POST', '/auth/login', { login: $('#login').val(), password: $('#password').val() });
        location.href = 'index.html';
    } catch (request) {
        $('#message').text(apiError(request));
    }
}

async function register() {
    $('#message').text('');
    try {
        await api('POST', '/auth/register', { login: $('#login').val(), password: $('#password').val() });
        await login(); // log user in
    } catch (request) {
        $('#message').text(apiError(request));
    }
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
$('#signup-form').on('submit', (event) => {
    event.preventDefault();
    register();
});
showSchoolLoginError();
