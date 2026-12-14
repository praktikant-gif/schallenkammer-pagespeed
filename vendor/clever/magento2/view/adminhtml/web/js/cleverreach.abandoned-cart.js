require(['jquery', 'loader', 'domReady!'], function ($) {
    'use strict';
    const loader = $('.cr-container').loader({
        icon: 'icon.gif',
        texts: {
            loaderText: '',
        },
    });

    const redirectUrl = document.getElementById('crRedirectUrl').value;
    const acPageUrl = document.getElementById('acPageUrl').value;
    const fetchSettingsUrl = document.getElementById('crFetchSettingsUrl');

    const createUrl = document.getElementById('crCreateUrl').value;
    const deleteUrl = document.getElementById('crDeleteUrl').value;
    const updateUrl = document.getElementById('crUpdateUrl').value;
    const editEmailUrl = document.getElementById('crEditEmailUrl').value;
    const editInSettingsUrl = document.getElementById('crEditInSettingsUrl').value;

    const saveBtn = document.getElementById('crSave');
    const editEmailBtn = document.getElementById('crEditEmail');
    const crTheaCheckBox = document.getElementById('crTHEA');
    const crEditAutomationButtons = document.querySelectorAll('.crEditEmail');
    const editInSettingsBtn = document.getElementById('crEditInSettings');
    const crAcDelayContainer = document.getElementById('crAcDelayContainer');
    const automationStatusCheckUrl = document.getElementById('crAutomationStatusCheckUrl').value;

    const errorMessage = document.getElementById('crAcError');
    const warningMessage = document.getElementById('crAcWarning');

    const activeStoreId = +document.getElementById('crActiveStoreId').value;
    setupPage();

    const acCheckBox = document.getElementById(`crAc`);
    const delayOptions = document.querySelectorAll('input[name="hours"]');

    let automation = acCheckBox.checked;
    let hours = document.querySelector('input[name="hours"]:checked').value;

    let initialState;
    saveBtn.disabled = true;

    function setupPage() {
        CleverReach.Ajax.get(fetchSettingsUrl.value, null, function (response) {
            if (response) {
                document.querySelector('#crBuyersCheckbox').checked = response['buyers'];
                document.querySelector('#crContactsCheckbox').checked = response['contacts'];
            }

            const stores = document.getElementById('crActiveStores').children;

            Array.from(stores).forEach(s => {
                if (+s.dataset.storeId === activeStoreId) return;
                s.addEventListener('click', function () {
                    document.location.href = acPageUrl + '?s=' + s.dataset.storeId;
                });
            });

            const automation = acCheckBox.checked;
            const hours = document.querySelector('input[name="hours"]:checked').value;
            initialState = {
                activeStoreId,
                automation,
                hours,
            };

        }, 'json', true);
    }

    acCheckBox.addEventListener('change', function () {
        automation = acCheckBox.checked
        checkSaveOption();
    });

    delayOptions.forEach(el => {
        el.addEventListener('change', function () {
            hours = document.querySelector('input[name="hours"]:checked').value
            checkSaveOption();
        });
    });

    function checkSaveOption() {
        saveBtn.disabled = !(initialState.automation !== automation || initialState.hours !== hours);
    }

    saveBtn.addEventListener('click', function () {
        loader.loader('show');

        let url = createUrl;

        const body = {activeStoreId};
        if (initialState.automation !== automation) {
            if (!automation) {
                url = deleteUrl;
            }
        } else if (initialState.hours !== hours) {
            url = updateUrl;
            body.hours = hours;
        }

        CleverReach.Ajax.post(url + '?form_key=' + window.FORM_KEY, body, function (response) {
            if (response.success) {
                if (!automation) {
                    editEmailBtn.classList.add('cr-disabled');
                    crTheaCheckBox.checked = false;
                    crAcDelayContainer.classList.add('cr-disabled');
                }

                const creatingAutomation = !initialState.automation && automation;

                initialState.automation = automation;
                initialState.hours = hours;

                saveBtn.disabled = true;

                if (creatingAutomation) {
                    automationCheckStatus();
                } else {
                    loader.loader('hide');
                }
            }
        }, 'json', true);

    });

    crEditAutomationButtons.forEach(el => {
        el.addEventListener('click', function () {
            const theaId = editEmailBtn.dataset.theaId;
            if(!initialState.automation){
                return;
            }

            CleverReach.Ajax.post(redirectUrl + '?form_key=' + window.FORM_KEY, {param: editEmailUrl + `${theaId}`}, function (response) {
                if (response.url) {
                    const win = window.open(response.url, '_blank');
                    win.focus();
                }
            }, 'json', true);
        });
    });

    editInSettingsBtn.addEventListener('click', function () {
        document.location.href = editInSettingsUrl;
    });

    function automationCheckStatus() {
        CleverReach.Ajax.post(automationStatusCheckUrl + '?form_key=' + window.FORM_KEY,
            {activeStoreId: activeStoreId},
            function (response) {
                editEmailBtn.dataset.theaId = response.theaID;

                if (['created', 'incomplete'].indexOf(response.status) !== -1) {
                    if (response.status === 'created') {
                        editEmailBtn.classList.remove('cr-disabled');

                        errorMessage.hidden = true;
                        warningMessage.hidden = false;
                    } else {
                        acCheckBox.checked = false;
                        automation = acCheckBox.checked;
                        editEmailBtn.classList.add('cr-disabled');

                        errorMessage.hidden = false;
                        warningMessage.hidden = true;
                    }

                    loader.loader('hide');
                } else { // 'creating' or 'initialized'
                    setTimeout(automationCheckStatus, 1000);
                }
            }, 'json', true);
    }
});
