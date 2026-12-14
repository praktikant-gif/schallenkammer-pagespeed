define([
    'jquery',
    'uiRegistry',
    'Swissup_Checkout/js/scroll-to-error',
    'mage/validation',
    'mage/translate'
],function ($, registry, scrollToError) {
    'use strict';

    var swissupCheckoutFieldsEnabled = window.checkoutConfig.swissupCheckoutFieldsEnabled;

    function validateCheckboxes() {
        var checkboxes = $('.swissup-checkout-fields input[type="checkbox"][aria-required="true"]:not(:checked)');

        checkboxes.each(function () {
            if ($(this).closest('.control').find('.checkbox-error').length) {
                return;
            }

            $(this).closest('.control').append(
                '<div class="field-error checkbox-error">' +
                    '<span>' +
                        $.mage.__('This is a required field.') +
                    '</span>' +
                '</div>'
            );
        });

        checkboxes.off('.swissup-checkout-fields');
        checkboxes.on('change.swissup-checkout-fields', function () {
            $(this).closest('.control').find('.checkbox-error').remove();
        });

        return !checkboxes.length;
    }

    return {
        /**
         * Validate checkout fields
         *
         * @returns {Boolean}
         */
        validate: function (hideError) {
            var checkoutProvider,
                result;

            if (!swissupCheckoutFieldsEnabled || hideError) {
                return true;
            }

            checkoutProvider = registry.get('checkoutProvider');

            if (typeof checkoutProvider.get('swissupCheckoutFields') === 'undefined') {
                return true;
            }

            checkoutProvider.set('params.invalid', false);

            if (checkoutProvider.get('swissupCheckoutFields')) {
                checkoutProvider.trigger('swissupCheckoutFields.data.validate');
                result = validateCheckboxes() && !checkoutProvider.get('params.invalid');

                if (!result) {
                    scrollToError();
                }

                return result;
            }

            return false;
        }
    };
});
