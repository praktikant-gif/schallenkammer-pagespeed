require(['jquery', 'loader', 'domReady!'], function ($) {
    'use strict';

    window.addEventListener('message', function (event) {
            if (event.data === 'cr-auth-callback-action-finished') {
                onAuthCallbackFinished();
            }
        },
        false,
    );

    const loader = $('.cr-container').loader({
        icon: 'icon.gif',
        texts: {
            loaderText: document.getElementById('loaderText').value,
        },
    });

    function onAuthCallbackFinished() {
        let checkStatusUrl = window.document.getElementById('crCheckStatusUrl');
        showSpinner();

        if (elementExists(checkStatusUrl)) {
            let auth = new CleverReach.Authorization(checkStatusUrl.value, completeAuth);
            auth.getStatus();
        }
    }

    function completeAuth() {
        window.location.reload();
    }

    function showSpinner() {
        let iframe = window.document.querySelector('.cr-content-window');

        loader.loader('show');

        if (elementExists(iframe)) {
            iframe.style.display = 'none';
        }
    }

    function elementExists(element) {
        return typeof element !== 'undefined' && element !== null;
    }
});
