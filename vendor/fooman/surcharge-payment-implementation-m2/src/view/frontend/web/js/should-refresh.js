/*
 * @copyright Copyright (c) 2009 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

define(function () {
    'use strict';
    var counter = 1;
    return function (checkoutData, newValue) {
        if (!window.checkoutConfig.foomanPaymentSurchargeConfig.requiresPaymentRefresh) {
            return false;
        }
        if (typeof require.s.contexts._.config.config.mixins["Magento_Checkout/js/action/select-payment-method"] !== 'undefined'
            && typeof require.s.contexts._.config.config.mixins["Magento_Checkout/js/action/select-payment-method"]["Magento_SalesRule/js/action/select-payment-method-mixin"] !== 'undefined'
            && require.s.contexts._.config.config.mixins["Magento_Checkout/js/action/select-payment-method"]["Magento_SalesRule/js/action/select-payment-method-mixin"]) {
            //this mixin already reloads payment info so we may not need to do it again
            //return false;
        }
        return newValue != null && (counter++ === 1 || checkoutData.getSelectedPaymentMethod() != newValue.method);
    };
});