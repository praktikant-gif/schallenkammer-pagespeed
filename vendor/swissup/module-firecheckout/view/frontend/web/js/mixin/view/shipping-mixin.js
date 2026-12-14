define([
    'jquery',
    'Swissup_Checkout/js/scroll-to-error',
    'Magento_Checkout/js/model/quote'
], function ($, scrollToError, quote) {
    'use strict';

    var checkoutConfig = window.fcCheckoutConfig;

    return function (target) {
        if (!checkoutConfig || !checkoutConfig.isFirecheckout) {
            return target;
        }

        return target.extend({
            /**
             * @return {Boolean}
             */
            validateShippingInformation: function () {
                var result = this._super(),
                    event = $.Event('fc:validate-shipping-information', {
                        valid: result
                    });

                $('body').trigger(event);

                // try to scroll to third-party message
                setTimeout(scrollToError, 100);

                return event.valid;
            },

            setShippingInformation: function () {
                if (quote.firecheckout) {
                    quote.firecheckout.state.savingShippingStep = true;
                }

                this._super();

                if (quote.firecheckout) {
                    quote.firecheckout.state.savingShippingStep = false;
                }
            }
        });
    };
});
