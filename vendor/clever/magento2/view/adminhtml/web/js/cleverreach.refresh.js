(function () {
    document.addEventListener('DOMContentLoaded', function () {
        window.addEventListener('message', function (event) {
            if (event.data === 'cr-auth-callback-action-finished') {
                window.location.reload();
            }
        }, false);
    });
})();
