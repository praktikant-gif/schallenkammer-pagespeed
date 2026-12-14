define([
    'jquery',
    'mage/utils/wrapper',
    'Magento_Checkout/js/model/postcode-validator',
    'mage/translate'
], function ($, wrapper, postcodeValidator, $t) {
    'use strict';

    var checkoutConfig = window.fcCheckoutConfig;

    return function (target) {
        if (!checkoutConfig || !checkoutConfig.isFirecheckout) {
            return target;
        }

        target.validateDelay = 400;

        target.postcodeValidation = wrapper.wrap(
            target.postcodeValidation,
            // copied from 2 files:
            //  Magento/Checkout/view/frontend/web/js/model/billing-address-postcode-validator.js
            //  Magento/Checkout/view/frontend/web/js/model/shipping-rates-validator.js
            function (originalMethod, postcodeElement) {
                var countryId = postcodeElement.name.includes('billing')
                        ? $('.checkout-billing-address select[name="country_id"]:visible').val()
                        : $('.form-shipping-address select[name="country_id"]:visible').val(),
                    validationResult,
                    warnMessage;

                if (postcodeElement == null || postcodeElement.value() == null) {
                    return true;
                }

                postcodeElement.warn(null);
                validationResult = postcodeValidator.validate(postcodeElement.value(), countryId);

                if (!validationResult) {
                    warnMessage = $t('Provided Zip/Postal Code seems to be invalid.');

                    if (postcodeValidator.validatedPostCodeExample.length) {
                        warnMessage += $t(' Example: ') + postcodeValidator.validatedPostCodeExample.join('; ') + '. ';
                    }
                    warnMessage += $t('If you believe it is the right one you can ignore this notice.');
                    postcodeElement.warn(warnMessage);
                }

                return validationResult;
            }
        );

        return target;
    };
});
