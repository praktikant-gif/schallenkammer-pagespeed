require(['jquery', 'Magento_Ui/js/modal/confirm', 'loader', 'domReady!', 'mage/translate'], function ($, Confirm) {

    const loaderMain = $('.cr-main').loader({
        icon: 'icon.gif',
        texts: {
            loaderText: '',
        },
    });

    const errorPanel = document.querySelector('#saveErrorPanel');

    const redirectUrl = document.getElementById('crRedirectUrl').value;
    const saveUrl = document.getElementById('crFormsSaveUrl').value;
    const addUrl = document.getElementById('crFormsAddUrl').value;
    const editUrl = document.getElementById('crFormsEditUrl').value;

    const saveBtn = document.getElementById('crSaveForms');
    const addBtn = document.getElementById('crAddForm');
    const editBtns = document.querySelectorAll('.cr-edit-form');
    const copyBtns = document.querySelectorAll('.cr-copy-form');

    const crDoiSettingsChange = document.querySelector('#crDoiSettingsChange');

    const checkBoxes = Array.from(document.querySelectorAll('.admin__actions-switch-checkbox'));
    const selects = Array.from(document.querySelectorAll('.cr-forms-options'));

    let checkBoxesInitialStates = getCheckboxStates();
    let selectsInitialStates = getSelectStates();

    checkBoxes.forEach(el => {
        el.addEventListener('change', function () {
            let currentStates = getCheckboxStates();
            if (areEqual(currentStates, checkBoxesInitialStates)) {
                disableSave();
            } else {
                enableSave();
            }
        });
    });
    selects.forEach(el => {
        el.addEventListener('change', function () {
            let currentStates = getSelectStates();
            if (areEqual(currentStates, selectsInitialStates)) {
                disableSave();
            } else {
                enableSave();
            }
        });
    });

    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            if (isDOIEnabled()) {
                openConfirmationWindow();
            } else {
                saveAction(function () {});
            }
            checkBoxesInitialStates = getCheckboxStates();
            selectsInitialStates = getSelectStates();
        });
    }

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            openOnCleverReach(redirectUrl, { param: addUrl });
        });
    }

    if (editBtns.length > 0) {
        editBtns.forEach(editBtn => {
            editBtn.addEventListener('click', function () {
                openOnCleverReach(redirectUrl, { param: editUrl + `?id=${editBtn.dataset.formId}` });
            });
        });
    }

    if (copyBtns.length > 0) {
        copyBtns.forEach(copyBtn => {
            copyBtn.addEventListener('click', function () {
                const value = copyBtn.children[0].value;
                const textarea = document.createElement('textarea');

                document.querySelector('body').appendChild(textarea);
                textarea.value = value;
                textarea.select();

                document.execCommand('copy');

                if (value) {
                    console.log('content copied to clipboard');
                }
                textarea.remove();
            });
        });
    }

    function openConfirmationWindow() {
        return new Confirm({
            title: $.mage.__('Are you sure you want to enable the double opt-in?'),
            content: $.mage.__('Activating Double-Opt-in overrides the Magento Double-Opt-in function.'),
            modalClass: 'cr-confirm',
            actions: {},

            buttons: [
                {
                    text: $.mage.__('Do not Enable'),
                    class: 'action-secondary action-dismiss',
                    click: function (event) {
                        this.closeModal(event);
                    }
                },
                {
                    text: $.mage.__('Yes, Enable'),
                    class: 'action-primary action-accept',
                    click: function (event) {
                        var me = this;
                        saveAction(function () {
                            return me.closeModal(event);
                        })
                    }
                }
            ]
        });
    }

    function isDOIEnabled() {
        let currentCheckboxes = getCheckboxStates();
        for (let i = 0; i < currentCheckboxes.length; i++) {
            if (currentCheckboxes[i]) {
                return true;
            }
        }

        return false;
    }

    /**
     *
     * @param {{Closure}} afterSaveCallback
     */
    function saveAction(afterSaveCallback) {
        loaderMain.loader('show');
        saveBtn.disabled = true;
        const body = {};

        checkBoxes.forEach(el => {
            body[el.dataset.storeId] = { doi: el.checked };
        });
        selects.forEach(el => {
            body[el.dataset.storeId].defaultFormId = el.value;
        });

        CleverReach.Ajax.post(saveUrl + '?form_key=' + window.FORM_KEY, { data: JSON.stringify(body) }, function (response) {
            loaderMain.loader('hide');

            if (response.success === true) {
                crDoiSettingsChange.style.display = 'none';
                if (!errorPanel.classList.contains('hidden')) {
                    errorPanel.classList.add('hidden');
                }
            } else {
                errorPanel.classList.remove('hidden');
            }

            afterSaveCallback();
        }, 'json', true);
    }

    function enableSave() {
        if (!saveBtn.disabled) return;

        saveBtn.disabled = false;
        crDoiSettingsChange.style.display = 'inline';
    }

    function disableSave() {
        if (saveBtn.disabled) return;

        saveBtn.disabled = true;
        crDoiSettingsChange.style.display = 'none';
    }

    function openOnCleverReach(url, data) {
        CleverReach.Ajax.post(url + '?form_key=' + window.FORM_KEY, data, function (response) {
            if (response.url) {
                const win = window.open(response.url, '_blank');
                win.focus();
            }
        }, 'json', true);
    }

    function getCheckboxStates() {
        let checkboxes = Array.from(document.querySelectorAll('.admin__actions-switch-checkbox'))
        let states = [];
        checkboxes.forEach(el => {
            states.push(el.checked);
        });

        return states;
    }

    function getSelectStates() {
        let states = [];
        selects.forEach(el => {
            states.push(el.value);
        });

        return states;
    }

    function areEqual(array1, array2) {
        return array1.length === array2.length && array1.every((value, index) => value === array2[index]);
    }
});

