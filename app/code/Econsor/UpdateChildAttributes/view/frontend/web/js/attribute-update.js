define([
    'jquery',
    'ko',
    'jquery-ui-modules/widget'
], function ($, ko) {
    $.widget('updatechildattributes.attributeUpdate', {
        options: {
            mainProductId: undefined,
            attributes: {},
            attributeValues: {}
        },
        observables: {
            productId: ko.observable()
        },

        _create: function (){
            this._super();

            this.observables.productId.subscribe($.proxy(this.updateAttributes, this));
        },

        updateAttributes: function (productId) {

            let self = this;
            if (productId === -1) {
                productId = self.options.mainProductId;
            }
            $.each(self.options.attributes, function (attributeCode, selectors) {
                if (self.options.attributeValues[productId] !== undefined && self.options.attributeValues[productId][attributeCode] !== undefined) {
                    $.each(selectors, function (key, selector) {
                        let $updateItem = $(selector);
                        $updateItem.html(self.options.attributeValues[productId][attributeCode]);
                    });
                } else if (self.options.attributeValues[self.options.mainProductId] !== undefined && self.options.attributeValues[self.options.mainProductId][attributeCode] !== undefined) {
                    $.each(selectors, function (key, selector) {
                        let $updateItem = $(selector);
                        $updateItem.html(self.options.attributeValues[self.options.mainProductId][attributeCode]);
                    });
                }
            });
        }
    });

    return $.updatechildattributes.attributeUpdate;
});
