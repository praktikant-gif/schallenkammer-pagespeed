require(['jquery', 'Magento_Ui/js/modal/confirm', 'domReady!'], function ($, Confirm) {
    'use strict';

    const helpUrl = document.getElementById('crHelpUrl').value;

    const retrySyncUrl = document.getElementById('crRetrySyncUrl').value;
    const redirectUrl = document.getElementById('crRedirectUrl').value;

    const helpButton = document.getElementById('crHelp');
    const disconnectButton = document.getElementById('crDisconnect');

    const retrySynchronization = document.getElementById('crRetrySync');

    if (retrySynchronization) {
        retrySynchronization.addEventListener('click', function () {
            sendAjax(retrySyncUrl);
        });
    }

    const buttons = [
        document.getElementById('crBuildEmail'),
        document.getElementById('crBuildEmail-primary'),
        document.getElementById('crReports'),
        document.getElementById('crForms'),
        document.getElementById('crThea'),
        document.getElementById('crEmails'),
    ];

    for (const b of buttons) {
        if (b) {
            b.addEventListener('click', function () {
                openOnCleverReach(redirectUrl, { param: b.dataset.url });
            });
        }
    }

    const blogButton = document.getElementById('crPush');
    if (blogButton) {
        blogButton.addEventListener('click', function () {
            window.open(blogButton.dataset.url);
        })
    }


    const reportPanel = document.getElementById('crReportPanel');
    if (reportPanel) {
        document.getElementById('crReportClose').addEventListener('click', function () {
            reportPanel.remove();
        });
    }

    helpButton.addEventListener('click', function () {
        const win = window.open(helpUrl, '_blank');
        win.focus();
    });

    disconnectButton.addEventListener('click', function () {
        new Confirm({
            title: document.getElementById('popupTitle').value,
            content: document.getElementById('popupContent').value,
            actions: {
                confirm: function () {
                    const uninstallUrl = document.getElementById('crUninstallUrl').value;
                    sendAjax(uninstallUrl);
                },
            },
        });
    });

    function openOnCleverReach(url, data) {
        CleverReach.Ajax.post(url + '?form_key=' + window.FORM_KEY, data, function (response) {
            if (response.url) {
                const win = window.open(response.url, '_blank');
                win.focus();
            }
        }, 'json', true);
    }

    function sendAjax(url, body = null) {
        CleverReach.Ajax.post(url + '?form_key=' + window.FORM_KEY, body, function (response) {
            if (response.success === true) {
                location.reload();
            }
        }, 'json', true);
    }
});

function getSupportConsole() {
    const displayParamsUrl = document.getElementById('crDisplayParamsUrl').value;
    fetch(displayParamsUrl)
        .then(response => response.json())
        .then(data => console.log(data));
}

function postSupportConsole(data) {
    const updateParamsUrl = document.getElementById('crUpdateParamsUrl').value;
    fetch(updateParamsUrl + '?form_key=' + window.FORM_KEY, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data),
    })
        .then(response => response.json())
        .then(data => console.log(data));
}