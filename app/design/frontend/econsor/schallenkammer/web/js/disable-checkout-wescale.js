define([
    'jquery',
    'Magento_Customer/js/customer-data',
    'mage/cookies'
], function ($, customerData) {
    'use strict';

    return function (config, element) {
        $(document).ready(function () {
            const hasWescaleUser = $.cookie('WescaleUser');

            if (hasWescaleUser) {
                const button = $('#top-cart-btn-checkout');
                if (button.length) {
                    button.prop('disabled', true);
                    button.addClass('disabled');
                    button.attr('title', 'Checkout disabled for WescaleUser');
                }
            }
        });
    };
});