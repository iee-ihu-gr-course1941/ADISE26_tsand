async function api(method, path, body) {
    const response = await $.ajax({
        url: 'api.php/v1' + path,
        method: method,
        contentType: 'application/json',
        dataType: 'json',
        cache: false,
        data: body === undefined ? undefined : JSON.stringify(body),
    });
    return response.data;
}

function apiError(request) {
    return request.responseJSON?.data?.error ?? 'Something went wrong, please try again.';
}
