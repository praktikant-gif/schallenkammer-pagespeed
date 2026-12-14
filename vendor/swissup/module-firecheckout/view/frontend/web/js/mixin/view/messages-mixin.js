define([
    'jquery'
], function ($) {
    'use strict';

    var checkoutConfig = window.fcCheckoutConfig;

    return function (target) {
        if (!checkoutConfig || !checkoutConfig.isFirecheckout) {
            return target;
        }

        return target.extend({
            /**
             * @param {Boolean} isHidden
             */
            onHiddenChange: function (isHidden) {
                // Hide message block if needed
                if (isHidden) {
                    setTimeout(function () {
                        $(this.selector).hide('slow');

                        //commented because effect-blind.js(1.13.1) is having show & hide issue
                        // $(this.selector).hide('blind', {}, this.hideSpeed);
                    }.bind(this), 8000);
                }
            }
        });
    };
});
