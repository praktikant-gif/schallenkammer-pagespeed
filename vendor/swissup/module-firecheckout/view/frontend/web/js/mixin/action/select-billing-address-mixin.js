define([
    'jquery',
    'mage/utils/wrapper',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/checkout-data',
    'Magento_Checkout/js/action/create-billing-address'
], function ($, wrapper, quote, checkoutData, createBillingAddress) {
    'use strict';

    var checkoutConfig = window.fcCheckoutConfig;

    return function (target) {
        if (!checkoutConfig || !checkoutConfig.isFirecheckout) {
            return target;
        }

        /**
         * Don't set billing address if "Place Order" was just pressed (2.2.8 bugfix)
         */
        return wrapper.wrap(target, function (originalAction, billingAddress) {
            var checkbox = $('#billing-address-same-as-shipping-shared');

            if (quote.firecheckout && quote.firecheckout.state.placeOrderPressed) {
                // 2.2.8 compatiblity to fix equal billing and shipping addresses
                return;
            }

            if (quote.firecheckout &&
                !quote.firecheckout.state.initialPageLoad && !quote.firecheckout.state.updateBillingAddressPressed &&
                checkbox.length && checkbox.is(':visible') && !checkbox.prop('checked') &&
                billingAddress.getCacheKey() === quote.shippingAddress()?.getCacheKey()
            ) {
                return;
            }

            if (quote.firecheckout?.state.initialPageLoad &&
                checkoutData.getSelectedBillingAddress() === 'new-customer-billing-address' &&
                checkoutData.getNewCustomerBillingAddress()
            ) {
                billingAddress = createBillingAddress(checkoutData.getNewCustomerBillingAddress());
            }

            originalAction(billingAddress);
        });
    };
});
