define(['jquery'], function ($) {
    'use strict';

    var selector = '#individual-Request, .action.primary.indireq';
    $(document).on('click', selector, function (event) {
        var dialog = $('#contact-popup-modal');
        if (!dialog.length) {
            return;
        }
        event.preventDefault();
        if (dialog.data('contactModalLoading')) {
            return;
        }
        dialog.data('contactModalLoading', true);
        require(['Magento_Ui/js/modal/modal'], function (modal) {
            dialog.data('contactModalLoading', false);
            if (!dialog.modal('instance')) {
                modal({
                    type: 'popup',
                    responsive: true,
                    innerScroll: true,
                    buttons: [],
                    opened: function () {
                        dialog.closest('.modal-popup').find('.modal-footer').hide();
                    }
                }, dialog);
            }
            dialog.modal('openModal');
        }, function () {
            dialog.data('contactModalLoading', false);
            var contact = document.querySelector('#action-contact[href]');
            if (contact && contact.origin === location.origin && contact.pathname !== location.pathname) {
                location.assign(contact.href);
            }
        });
    });
    return function () {};
});
