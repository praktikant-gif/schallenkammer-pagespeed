define([
    'jquery',
    'underscore',
    'uiRegistry',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/action/set-shipping-information',
    'Swissup_Firecheckout/js/model/validator',
    'Swissup_Firecheckout/js/model/layout'
], function ($, _, registry, quote, setShippingInformationAction, validator, layout) {
    'use strict';

    var checkoutConfig = window.fcCheckoutConfig;

    return function (target) {
        if (!checkoutConfig || !checkoutConfig.isFirecheckout) {
            return target;
        }

        return target.extend({
            /**
             * @param {HTMLElement} context
             */
            initListeners: function (context) {
                $('#customer-email').on('change', function () {
                    this.validate();
                }.bind(this));

                setTimeout(this.observeShippingChanges.bind(this), 1000);

                return this._super(context);
            },

            observeShippingChanges: function () {
                var scopes = [
                    '.form-shipping-address input',
                    '.form-shipping-address select',
                    '.form-shipping-address textarea'
                ];

                $(document).on('change paste cut', scopes.join(','), _.debounce(function () {
                    this.validate();
                }.bind(this), 300));
            },

            validate: function () {
                var result = this._super();

                if (this.actions && this.actions.disable) {
                    if (!this.silentlyValidateShippingInformation()) {
                        this.actions.disable();
                    }
                }

                return result;
            },

            onClick: function () {
                this._super();
                validator.validateShippingAddress();
                validator.validateShippingRadios();
            },

            beforePayment: function (resolve, reject) {
                var promise = $.Deferred(),
                    parent = this._super.bind(this, resolve, reject);

                if (quote.isVirtual() || layout.isMultistep()) {
                    return parent();
                }

                setShippingInformationAction().then(() => {
                    promise.resolve();
                    parent();
                }).fail(response => {
                    reject(response.responseJSON?.message || 'Unable to save shipping information');
                });

                return promise;
            },

            /**
             * [silentlyValidateShippingInformation description]
             */
            silentlyValidateShippingInformation: function () {
                var shipping = registry.get('checkout.steps.shipping-step.shippingAddress'),
                    address = registry.get('checkout.steps.shipping-step.shippingAddress.shipping-address-fieldset');

                if (quote.isVirtual() || layout.isMultistep() || !shipping.isFormInline || !address) {
                    return true;
                }

                return validator.isValidUiComponent(address);
            }
        });
    };
});
