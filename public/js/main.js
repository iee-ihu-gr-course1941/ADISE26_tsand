// on page open
showSchoolLoginError();
loadUser();

function showView(name) {
    const view = $('#view-' + name);
    if (!view.length) return;

    $('.view').prop('hidden', true);
    view.prop('hidden', false);
    view.find('h2').first().trigger('focus');
}

$(document).on('click', '[data-view]', function () {
    $('#message').text('');
    showView(this.dataset.view);
});