<?php

require_once __DIR__ . '/../models/users.model.php';
require_once __DIR__ . '/../models/sessions.model.php';

function handle_register_service(string $login, string $password): ?array
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $id = handle_register_model($login, $login, $hash); // display name starts as the login
    if ($id === null) return null;

    return ['id' => $id, 'username' => $login, 'login' => $login];
}

function handle_login_service(string $login, string $password): ?array
{
    $user = handle_login_model($login);
    if ($user === null || $user['password_hash'] === null) return null;

    if (!password_verify($password, $user['password_hash'])) return null;

    return ['id' => $user['id'], 'username' => $user['username'], 'login' => $user['login']];
}

function get_school_login_url_service(string $state_token): string
{
    require __DIR__ . '/../../private/oauth.php';

    return 'https://login.iee.ihu.gr/authorization/?' . http_build_query([
        'client_id' => $OAUTH_CLIENT_ID,
        'response_type' => 'code',
        'scope' => 'profile',
        'redirect_uri' => $OAUTH_REDIRECT_URI,
        'state' => $state_token,
    ]);
}

function handle_school_login_service(string $code): ?int
{
    require __DIR__ . '/../../private/oauth.php';

    $token = request_school_service('https://login.iee.ihu.gr/token', [
        CURLOPT_POSTFIELDS => http_build_query([
            'client_id' => $OAUTH_CLIENT_ID,
            'client_secret' => $OAUTH_CLIENT_SECRET,
            'grant_type' => 'authorization_code',
            'code' => $code,
        ]),
    ]);
    $access_token = $token['access_token'] ?? null;
    if (!is_string($access_token)) return null;

    $profile = request_school_service('https://api.iee.ihu.gr/profile', [
        CURLOPT_HTTPHEADER => ['x-access-token: ' . $access_token],
    ]);
    $school_id = $profile['id'] ?? null;
    $name = $profile['cn'] ?? null;
    if ((!is_string($school_id) && !is_int($school_id)) || $school_id === '' || !is_string($name) || $name === '') {
        error_log('School profile has no usable id/cn, fields: ' . implode(', ', array_keys($profile ?? [])));
        return null;
    }

    return handle_school_login_model((string)$school_id, mb_substr($name, 0, 64, 'UTF-8'));
}

function request_school_service(string $url, array $options): ?array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, $options + [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
    ]);
    $body = curl_exec($curl);
    if ($body === false) {
        error_log("School request to $url failed: " . curl_error($curl));
        return null;
    }

    $data = json_decode($body, true);
    if (!is_array($data) || isset($data['error'])) {
        error_log("School request to $url rejected: " . json_encode($data['error'] ?? 'not JSON'));
        return null;
    }

    return $data;
}

function handle_logout_service(string $token): void
{
    handle_logout_model($token);
}

function handle_me_service(int $user_id): ?array
{
    return handle_me_model($user_id);
}

function check_session_service(string $token): ?int
{
    return check_session_model($token);
}

function create_auth_session_service(int $user_id): array
{
    $token = bin2hex(random_bytes(32));
    $expires_at = time() + 7 * 24 * 60 * 60;

    insert_session_model($token, $user_id, $expires_at);

    return ['token' => $token, 'expires_at' => $expires_at];
}
