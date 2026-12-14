require(['jquery', 'loader', 'domReady!'], function ($) {
    'use strict';

    const loader = $('.cr-container').loader({
        icon: 'icon.gif',
        texts: {
            loaderText: document.getElementById('loaderText').value,
        },
    });

    const testConfigurationUrl = document.getElementById('cr-test-server-configuration-url').value;
    const statusCheckUrl = document.getElementById('cr-check-status-url').value;
    let autoconfigureFailed = document.getElementById('cr-autoconfigure-failed').value;
    const retryTest = document.getElementById('cr-retryTest');

    loader.loader('show');

    retryTest.addEventListener('click', function () {
        autoconfigureFailed = false;
        toggleErrorPanel();
        startConfigurationTest(testConfigurationUrl);
        setTimeout(checkConfigurationStatus, 250);
    });


    if (autoconfigureFailed) {
        toggleErrorPanel();
    } else {
        checkConfigurationStatus();
    }

    function toggleErrorPanel() {
        if (autoconfigureFailed) {
            document.getElementById('autoconfigureErrorPanel').classList.remove('hidden');
            loader.loader('hide');
        } else {
            document.getElementById('autoconfigureErrorPanel').classList.add('hidden');
            loader.loader('show');
        }
    }

    function startConfigurationTest(url) {
        CleverReach.Ajax.post(url + '?form_key=' + window.FORM_KEY, null, function () {
        }, 'json', true);
    }

    function checkConfigurationStatus() {
        CleverReach.Ajax.get(statusCheckUrl + '?form_key=' + window.FORM_KEY, null, function (response) {
            switch (response.status) {
                case 'started':
                    setTimeout(checkConfigurationStatus, 250);
                    break;
                case 'succeeded':
                    setTimeout(function () {
                        location.reload();
                    }, 250);
                    break;
                case 'failed':
                    autoconfigureFailed = true;
                    toggleErrorPanel();
                    break;
                default:
                    startConfigurationTest(testConfigurationUrl);
                    setTimeout(checkConfigurationStatus, 250);
            }
        }, 'json', true);
    }
});
