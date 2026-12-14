define([
    'jquery',
    'ko',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/address-converter',
    'Magento_Checkout/js/view/shipping' // fixes payment method error
], function ($, ko, quote, addressConverter) {
    'use strict';

    var checkoutConfig = window.fcCheckoutConfig,
        isAddressDetailsVisible,
        isAddressSameAsShipping,
        lastShippingAddress = {};

    return function (target) {
        if (!checkoutConfig || !checkoutConfig.isFirecheckout) {
            return target;
        }

        return target.extend({
            initObservable: function () {
                this._super();

                isAddressDetailsVisible = this.isAddressDetailsVisible;
                isAddressSameAsShipping = this.isAddressSameAsShipping;

                if (checkoutConfig.swissup.firecheckout.payment.address_instant_save) {
                    /**
                     * Magento shows address details when billing address is saved.
                     * We do not want to do this. Instead, we show details, only if address
                     * same as shipping. Otherwise - billing form is always visible.
                     */
                    this.isAddressDetailsVisible = ko.pureComputed({
                        read: isAddressSameAsShipping,
                        write: function () {
                            isAddressDetailsVisible(false);
                        }
                    });
                }

                this.storepickupFixes();

                return this;
            },

            storepickupFixes: function () {
                var canValidate = true,
                    oldIsAddressSameAsShipping = isAddressSameAsShipping(),
                    storePickup;

                isAddressSameAsShipping.subscribe(flag => {
                    if (canValidate && flag && storePickup?.isStorePickupSelected?.()) {
                        canValidate = false;
                        oldIsAddressSameAsShipping = true;
                        isAddressSameAsShipping(false);
                        canValidate = true;
                    }
                });

                $.async('#store-pickup', el => {
                    storePickup = ko.dataFor(el);
                    storePickup?.isStorePickupSelected?.subscribe(flag => {
                        if (flag) {
                            oldIsAddressSameAsShipping = isAddressSameAsShipping();
                            isAddressSameAsShipping(false);
                        } else {
                            isAddressSameAsShipping(oldIsAddressSameAsShipping);
                        }
                    });

                    if (storePickup?.isStorePickupSelected?.()) {
                        isAddressSameAsShipping(false);
                    }
                });
            },

            updateAddress: function () {
                quote.firecheckout.state.updateBillingAddressPressed = true;

                if (!this.selectedAddress() || this.isAddressFormVisible()) {
                    this.source.set('params.invalid', false);
                    this.source.trigger(this.dataScopePrefix + '.data.validate');

                    if (this.source.get(this.dataScopePrefix + '.custom_attributes')) {
                        this.source.trigger(this.dataScopePrefix + '.custom_attributes.data.validate');
                    }

                    if (this.source.get('params.invalid')) {
                        return; // Don't save billing address when it has invalid fields.
                    }
                }

                this._super();
            },

            /**
             * Don't save billing address when it has invalid fields.
             *
             * Fixes ajax reload when address is rendered outside of
             * payment method container.
             */
            updateAddresses: function () {
                if (quote.firecheckout.state.updateBillingAddressPressed) {
                    quote.firecheckout.state.updateBillingAddressPressed = false;

                    if (this.source.get('params.invalid')) {
                        return;
                    }
                }

                this._super();
            },

            /**
             * Change logic to for billing before shipping position
             */
            useShippingAddress: function () {
                if ($('body').hasClass('fc-billing-before-shipping') && !this.selectedAddress()) {
                    this.useForShippingAddress();

                    if (!this.isAddressSameAsShipping()) {
                        return true;
                    }
                }

                return this._super();
            },

            /**
             * Make billing address in charge. When check "Use same address" - copy billing to shipping.
             */
            useForShippingAddress: function () {
                var billingScope = '.billing-address-form',
                    shippingScope = '.form-shipping-address',
                    sameAsShipping = this.isAddressSameAsShipping(),
                    billingAddress = quote.billingAddress(),
                    copyFrom = sameAsShipping ? billingScope : shippingScope,
                    copyTo = sameAsShipping ? shippingScope : billingScope;

                $('input[name], select[name], textarea[name]', copyFrom).each(function () {
                    var el = $('[name="' + this.name + '"]', copyTo),
                        checkable = ['checkbox', 'radio'].indexOf(el.attr('type')) > -1;

                    if (sameAsShipping) {
                        lastShippingAddress[this.name] = checkable ? el.prop('checked') : el.val();
                    }

                    if (checkable) {
                        el.prop('checked', $(this).prop('checked'));
                    } else {
                        el.val($(this).val())
                    }

                    el.trigger('change');
                });

                if (!sameAsShipping) {
                    // restore old shipping address in shipping form
                    $.each(lastShippingAddress, function (name, value) {
                        var el = $('[name="' + name + '"]', shippingScope),
                            checkable = ['checkbox', 'radio'].indexOf(el.attr('type')) > -1;

                        if (checkable) {
                            el.prop('checked', value);
                        } else {
                            el.val(value);
                        }

                        if (!el.attr('aria-required') || value || checkable) {
                            el.trigger('change');
                        }
                    });

                    // create new billing address to produce unique getCacheKey
                    quote.billingAddress(
                        addressConverter.formAddressDataToQuoteAddress(
                            addressConverter.quoteAddressToFormAddressData(billingAddress)
                        )
                    );
                }

                this.isAddressDetailsVisible(sameAsShipping);

                return true;
            }
        });
    };
});
