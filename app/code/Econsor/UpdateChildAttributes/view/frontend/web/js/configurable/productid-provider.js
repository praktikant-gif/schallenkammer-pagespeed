define([
    'jquery',
    'Econsor_UpdateChildAttributes/js/attribute-update'
], function ($) {
    return function (widget) {
        $.widget('mage.configurable', widget, {
            options: {
                attributeUpdateSelector: '.child-update-frame',
            },
            attributeUpdate: {},

            _create: function () {
                this._super();
                this.attributeUpdate = $(this.options.attributeUpdateSelector);
            },

            _configureElement: function (element) {
                this._super(element);
                if (this.attributeUpdate.length > 0) {
                    let widget = this.attributeUpdate.data('updatechildattributesAttributeUpdate');
                    if (widget !== undefined) {
                        if (!element.nextSetting  && this.simpleProduct) {
                            widget.observables.productId(this.simpleProduct);
                        } else {
                            widget.observables.productId(-1);
                        }
                    }
                }
            }
        });

        return $.mage.configurable;
    };
});
