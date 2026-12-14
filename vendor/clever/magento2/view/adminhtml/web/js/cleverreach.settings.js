require(['jquery', 'loader', 'domReady!'], function ($) {
    'use strict';

    const loaderMain = $('.cr-main').loader({
        icon: 'icon.gif',
        texts: {
            loaderText: document.getElementById('loaderText').value,
        },
    });

    const loaderOlderImport = $('.cr-order-data-wrapper').loader({
        icon: 'icon.gif',
        texts: {
            loaderText: document.getElementById('loaderText').value,
        },
    });

    const errorPanel = document.querySelector('#syncErrorPanel');

    const subscribersExistsInSystem = document.querySelector('#crSubscribersExists');
    const saveSettingsUrl = document.querySelector('#crSaveSettingsAfterUrl');
    const fetchSettingsUrl = document.querySelector('#crFetchSettingsUrl');
    const checkStatusUrl = document.querySelector('#crCheckSecondarySyncStatusUrl');
    const reforceSyncUrl = document.querySelector('#crReforceSyncUrl');
    const importOlderUrl = document.querySelector('#crImportOlderUrl');

    const subscribers = document.querySelector('#crSubscribersCheckbox');
    const buyersCheckbox = document.querySelector('#crBuyersCheckbox');
    const contactsCheckbox = document.querySelector('#crContactsCheckbox');

    const saveButton = document.querySelector('#crInitialSyncSettingsImportButton');
    const reforceSyncButton = document.querySelector('#crInitialSyncSettingsCancelButton');
    const crSyncSettingsChange = document.querySelector('#crSyncSettingsChange');

    const crOlderDataEnabled = document.querySelector('#crOrderDataEnabled').value;
    const importOlderButton = document.querySelector('#crImportOlderButton');
    const checkImportOlderUrl = document.querySelector('#crCheckImportOlderUrl');

    let emailContainer = document.getElementById('email-label-container');
    let patternContainer = document.getElementById('pattern-label-container');
    let filterType = document.getElementById('filter-select');
    let emails = document.getElementById('blacklist-emails');
    let patterns = document.getElementById('blacklist-patterns');
    let savedFilterType = '';
    let savedEmails = '';
    let savedPatterns = '';

    let advancedRecipientImportConfigurationButton = document.getElementById('advanced-recipient-import-configuration-button');
    let advancedRecipientImportConfigurationContent = document.getElementById('advanced-recipient-import-configuration-content');

    const initialSettings = {
        subscribers: true,
        buyers: false,
        contacts: false,
    };

    fetchCurrentSettings();
    checkSecondarySync();

    function fetchCurrentSettings() {
        CleverReach.Interval.get();

        CleverReach.Ajax.get(fetchSettingsUrl.value, null, function (response) {
            if (response) {
                buyersCheckbox.checked = response['buyers'];
                contactsCheckbox.checked = response['contacts'];

                initialSettings.buyers = response['buyers'];
                initialSettings.contacts = response['contacts'];

                filterType.value = response['type'];
                filterType.value === 'static' ? emails.value = response['rule'] : patterns.value = response['rule'];

                savedFilterType = filterType.value;
                savedEmails = emails.value;
                savedPatterns = patterns.value;

                if(filterType.value === 'static') {
                    emailContainer.style.display = 'block';
                    patternContainer.style.display = 'none';
                } else {
                    emailContainer.style.display = 'none';
                    patternContainer.style.display = 'block';
                }

                advancedRecipientImportConfigurationButton.style.display = 'none';
                advancedRecipientImportConfigurationContent.style.display = 'block';
                advancedRecipientImportConfigurationContent.classList.add('configure-email-settings-page');

                setImportButtonState();
            }
        }, 'json', true);
    }

    /**
     * Disables import button if subscribers doesn't exist in system and none of the rest receivers is not selected and filter configuration is not changed
     */
    function setImportButtonState() {
        saveButton.disabled =
            buyersCheckbox && buyersCheckbox.checked === initialSettings.buyers
            && contactsCheckbox && contactsCheckbox.checked === initialSettings.contacts &&
            !blacklistConfigurationChanged();
    }

    function blacklistConfigurationChanged() {
        return filterType.value !== savedFilterType ||
            (filterType.value === 'static' && savedFilterType === 'static' && emails.value !== savedEmails) ||
            (filterType.value !== 'static' && savedFilterType !== 'static' && patterns.value !== savedPatterns);
    }

    function checkFormChanged() {
        if (initialSettings.buyers !== buyersCheckbox.checked || initialSettings.contacts !== contactsCheckbox.checked) {
            crSyncSettingsChange.style.display = 'inline';
        }

        if (initialSettings.buyers === buyersCheckbox.checked && initialSettings.contacts === contactsCheckbox.checked) {
            crSyncSettingsChange.style.display = 'none';
        }
    }

    function displayError(message) {
        removeError();
        var notification = document.createElement('div');
        notification.classList.add('message', 'message-error');
        notification.innerHTML = '<div>' + message + '</div>';

        var messagesContainer = document.getElementById('cr-notifications');
        messagesContainer.appendChild(notification);
    }

    function removeError() {
        const crTabSettings = document.getElementById('cr-notifications');
        if (crTabSettings) {
            const noticeElement = crTabSettings.querySelector('.message.message-error');

            if (noticeElement) {
                crTabSettings.removeChild(noticeElement);
            }
        }
    }

    if (saveButton) {
        saveButton.addEventListener('click', function () {
            setFormToReadOnlyState();
            const selectedOptions = ['subscribers'];
            const blacklistFilter = {};
            let intervalType = document.getElementById('cr-interval-type'),
                customTime = document.getElementById('cr-interval-time'),
                customInterval = document.getElementById('cr-custom-interval');

            if (buyersCheckbox.checked) {
                selectedOptions.push('buyers');
            }

            if (contactsCheckbox.checked) {
                selectedOptions.push('contacts');
            }

            if (!customInterval.value) {
                customInterval.style.border = '1px solid #ee7d7d';

                return;
            }


            blacklistFilter.type = filterType.value;
            if (filterType.value === 'static' && emails !== null) {
                blacklistFilter.rule = emails.value;
            } else if (filterType.value !== 'static' && patterns !== null) {
                blacklistFilter.rule = patterns.value;
            } else {
                blacklistFilter.rule = '';
            }

            savedFilterType = filterType.value;
            savedEmails = emails.value;
            savedPatterns = patterns.value;

            let date = new Date();
            let [hours, mins] = customTime.value.split(':');
            date.setHours(hours, mins);

            const body = {
                'syncSettings': selectedOptions,
                'blacklistFilter': JSON.stringify(blacklistFilter),
                'intervalSettings': JSON.stringify({
                    'intervalType': intervalType.value,
                    'customInterval': customInterval.value,
                    'customTime': parseInt('' + date.getTime() / 1000)
                })
            };

            CleverReach.Ajax.post(saveSettingsUrl.value + '?form_key=' + window.FORM_KEY, body, (response) => {
                if (response.success) {
                    removeError();
                    /**
                     * Check if reforce sync should also be run
                     **/
                    const selectedOptionsLength = selectedOptions.length;
                    let initialSettingsLength = 0;
                    const initialSettingsValues = Object.values(initialSettings);
                    for (const optionValue of initialSettingsValues) {
                        if (optionValue) {
                            initialSettingsLength++;
                        }
                    }
                    initialSettings.buyers = buyersCheckbox.checked;
                    initialSettings.contacts = contactsCheckbox.checked;
                    if (selectedOptionsLength > initialSettingsLength) {
                        reforceSyncButton.click();
                    }

                    checkSecondarySync();
                    checkFormChanged();

                    CleverReach.Interval.settings = {
                        intervalType: intervalType.value,
                        nextRun: customTime.value,
                        interval: customInterval.value
                    };
                } else {
                    removeError();
                    displayError(response.message);
                    enableForm();
                }
            }, 'json', true);
        });
    }

    reforceSyncButton.addEventListener('click', function () {
        loaderMain.loader('show');

        CleverReach.Ajax.post(reforceSyncUrl.value + '?form_key=' + window.FORM_KEY, null, function (response) {
            if (response.success) {
                setFormToReadOnlyState();
                checkSecondarySync();
            } else {
                setFormToFailureState();
            }
        }, 'json', true);
    });

    function checkSecondarySync() {
        setFormToReadOnlyState();

        CleverReach.Ajax.get(checkStatusUrl.value + '?form_key=' + window.FORM_KEY, null, function (response) {
            if (response.status === 'completed') {
                enableForm();
            } else if (response.status === 'failed') {
                setFormToFailureState();
            } else {
                setTimeout(function () {
                    checkSecondarySync();
                }, 250);
            }
        }, 'json', true);
    }

    function setFormToFailureState() {
        loaderMain.loader('hide');

        buyersCheckbox.style.pointerEvents = 'none';
        contactsCheckbox.style.pointerEvents = 'none';
        saveButton.disabled = true;
        errorPanel.classList.remove('hidden');
    }

    function enableForm() {
        loaderMain.loader('hide');

        buyersCheckbox.style.pointerEvents = '';
        contactsCheckbox.style.pointerEvents = '';
        saveButton.style.pointerEvents = '';
        buyersCheckbox.classList.remove('cr-disabled');
        subscribers.classList.remove('cr-disabled');
        contactsCheckbox.classList.remove('cr-disabled');

        if (!errorPanel.classList.contains('hidden')) {
            errorPanel.classList.add('hidden');
        }

        setImportButtonState();
    }

    function setFormToReadOnlyState() {
        buyersCheckbox.style.pointerEvents = 'none';
        contactsCheckbox.style.pointerEvents = 'none';
        saveButton.style.pointerEvents = 'none';
        buyersCheckbox.classList.add('cr-disabled');
        subscribers.classList.add('cr-disabled');
        contactsCheckbox.classList.add('cr-disabled');
    }

    if (buyersCheckbox) {
        buyersCheckbox.addEventListener('change', function () {
            if (buyersCheckbox.checked === false) {
                contactsCheckbox.checked = false;
            }

            setImportButtonState();
            checkFormChanged();
        });
    }

    if (contactsCheckbox) {
        contactsCheckbox.addEventListener('change', function () {
            if (contactsCheckbox.checked) {
                buyersCheckbox.checked = true;
            }

            setImportButtonState();
            checkFormChanged();
        });
    }

    if (crOlderDataEnabled) {
        importOlderButton.addEventListener('click', function () {
            loaderOlderImport.loader('show');
            CleverReach.Ajax.post(importOlderUrl.value + '?form_key=' + window.FORM_KEY, null, function (response) {
                if (response.success) {
                    checkOlderSync();
                }
            }, 'json', true);
        });
    }

    if (filterType) {
        filterType.addEventListener('change', function () {
            setImportButtonState();
            checkFormChanged();
        });
    }

    if (emails) {
        emails.addEventListener('change', function () {
            setImportButtonState();
            checkFormChanged();
        });
    }

    if (patterns) {
        patterns.addEventListener('change', function () {
            setImportButtonState();
            checkFormChanged();
        });
    }

    function checkOlderSync() {
        CleverReach.Ajax.get(checkImportOlderUrl.value + '?form_key=' + window.FORM_KEY, null, function (response) {
            if (response.status === 'completed') {
                document.querySelector('.cr-order-data-wrapper').classList.add('cr-disabled');
                loaderOlderImport.loader('hide');
            } else if (response.status === 'failed' || response.status === 'aborted') {
                loaderOlderImport.loader('hide');
            } else {
                setTimeout(function () {
                    checkOlderSync();
                }, 250);
            }
        }, 'json', true);
    }
});
