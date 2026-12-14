require(['domReady!'], function () {
    'use strict';

    const theaStatusCheckUrl = document.getElementById('crTheaStatusCheckUrl').value;
    const activeStoreId = +document.getElementById('crActiveStoreId').value;
    const crTheaCheckBox = document.getElementById('crTHEA');
    const crAcDelayContainer = document.getElementById('crAcDelayContainer');

    function checkStatus() {
        CleverReach.Ajax.post(theaStatusCheckUrl + '?form_key=' + window.FORM_KEY,
            {activeStoreId: activeStoreId},
            function (response) {
                if ((response.theaIsActive && response.automationIsActive) !== crTheaCheckBox.checked) {
                    crTheaCheckBox.checked = response.theaIsActive && response.automationIsActive;

                    if (response.theaIsActive && response.automationIsActive) {
                        crAcDelayContainer.classList.remove('cr-disabled');
                    } else {
                        crAcDelayContainer.classList.add('cr-disabled');
                    }
                }

                setTimeout(checkStatus, 5000);
            }, 'json', true);
    }

    checkStatus();
});
