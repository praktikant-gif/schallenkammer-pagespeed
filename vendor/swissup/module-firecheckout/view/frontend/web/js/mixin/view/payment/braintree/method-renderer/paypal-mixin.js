define([
    'Magento_Checkout/js/action/set-shipping-information',
    'Magento_Checkout/js/model/payment/additional-validators',
    'Swissup_Firecheckout/js/model/validator',
    'Swissup_Firecheckout/js/model/layout'
], function (setShippingInformationAction, additionalValidators, validator, layout) {
    'use strict';

    var checkoutConfig = window.fcCheckoutConfig;

    return function (target) {
        if (!checkoutConfig || !checkoutConfig.isFirecheckout || layout.isMultistep()) {
            return target;
        }

        additionalValidators.registerValidator({
            validate: function () {
                return validator.validateShippingAddress() && validator.validateShippingRadios();
            }
        });

        return target.extend({
            beforePlaceOrder: async function () {
                var parent = this._super.bind(this);

                await setShippingInformationAction();

                return parent();
            }
        });
    };
});
