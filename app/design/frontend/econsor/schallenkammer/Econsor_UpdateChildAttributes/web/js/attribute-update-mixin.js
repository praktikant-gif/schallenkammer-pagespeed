define([
    'jquery',
    'ko',
    'jquery-ui-modules/widget'
], function ($, ko) {
    return function (widget) {
        $.widget('updatechildattributes.attributeUpdate', {
            options: {
                mainProductId: undefined,
                attributes: {},
                attributeValues: {}
            },
            observables: {
                productId: ko.observable()
            },

            _create: function () {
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
                            let value = self.options.attributeValues[productId][attributeCode];
                            if(attributeCode == 'sku' && value.includes('GP'))
                            {
                                value='';
                            }
                            let $updateItem = $(selector);
                            $updateItem.html(value);
                        });
                    } else if (self.options.attributeValues[self.options.mainProductId] !== undefined && self.options.attributeValues[self.options.mainProductId][attributeCode] !== undefined) {
                        $.each(selectors, function (key, selector) {
                            let $updateItem = $(selector);
                            let value = self.options.attributeValues[self.options.mainProductId][attributeCode]
                            if(attributeCode == 'sku' && value.includes('GP'))
                            {
                                value='';
                            }
                            $updateItem.html();
                        });
                    }
                });
            }
        });


    return $.updatechildattributes.attributeUpdate;
}
});
