(function () {
    document.addEventListener('DOMContentLoaded', function () {
        let buyersCheckbox = document.getElementById('crBuyersCheckbox');
        let contactsCheckbox = document.getElementById('crContactsCheckbox');

        let importButton = document.getElementById('crInitialSyncSettingsImportButton');
        let cancelButton = document.getElementById('crInitialSyncSettingsCancelButton');

        let subscribersExistsInSystem = document.getElementById('crSubscribersExists');

        let saveSettingsUrl = document.getElementById('crSaveSettingsBeforeUrl');
        let cancelUrl = document.getElementById('crCancelSettingsBeforeUrl');

        let buyers = parseInt(document.querySelector('[data-buyers]').dataset.buyers);
        let contacts = parseInt(document.querySelector('[data-contacts]').dataset.contacts);

        let filterType = document.getElementById('filter-select');
        let emails = document.getElementById('blacklist-emails');
        let patterns = document.getElementById('blacklist-patterns');
        let emailContainer = document.getElementById('email-label-container');
        let patternContainer = document.getElementById('pattern-label-container');

        setImportButtonState();
        setInitialEmailFilterType();

        /**
         * Disables import button if subscribers doesn't exits in system and none of the rest receivers is not selected
         */
        function setImportButtonState() {
            if (importButton && subscribersExistsInSystem && subscribersExistsInSystem.value !== '1') {
                let sum = 0;
                if (buyersCheckbox.checked) {
                    sum += buyers;
                }

                if (contactsCheckbox.checked) {
                    sum += contacts;
                }

                const bothNotSelected = (buyersCheckbox && buyersCheckbox.checked === false) && (contactsCheckbox && contactsCheckbox.checked === false);

                importButton.disabled = bothNotSelected || (sum === 0);
            }
        }

        function setInitialEmailFilterType() {
            emailContainer.style.display = 'block';
            patternContainer.style.display = 'none';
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

        if (importButton) {
            importButton.addEventListener('click', function () {
                importButton.disabled = true;
                cancelButton.disabled = true;

                const selectedOptions = ['subscribers'];
                const blacklistFilter = {};

                if (buyersCheckbox.checked) {
                    selectedOptions.push('buyers');
                }

                if (contactsCheckbox.checked) {
                    selectedOptions.push('contacts');
                }

                blacklistFilter.type = filterType.value;
                if (filterType.value === 'static' && emails !== null) {
                    blacklistFilter.rule = emails.value;
                } else if (filterType.value !== 'static' && patterns !== null) {
                    blacklistFilter.rule = patterns.value;
                } else {
                    blacklistFilter.rule = '';
                }

                const body = {
                    'syncSettings': selectedOptions,
                    'blacklistFilter': JSON.stringify(blacklistFilter)
                };

                CleverReach.Ajax.post(saveSettingsUrl.value + '?form_key=' + window.FORM_KEY, body, function (response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        displayError(response.message);
                        importButton.disabled = false;
                        cancelButton.disabled = false;
                    }
                }, 'json', true);
            });
        }

        if (cancelButton) {
            cancelButton.addEventListener('click', function () {
                importButton.disabled = true;
                cancelButton.disabled = true;
                CleverReach.Ajax.post(cancelUrl.value + '?form_key=' + window.FORM_KEY, null, function (response) {
                    if (response.success) {
                        location.reload();
                    }
                }, 'json', true);
            });
        }

        if (buyersCheckbox) {
            buyersCheckbox.addEventListener('change', function () {
                if (!buyersCheckbox.checked) {
                    contactsCheckbox.checked = false;
                }
                setImportButtonState();
            });
        }

        if (contactsCheckbox) {
            contactsCheckbox.addEventListener('change', function () {
                if (contactsCheckbox.checked) {
                    buyersCheckbox.checked = true;
                }
                setImportButtonState();
            });
        }
    });
})();
