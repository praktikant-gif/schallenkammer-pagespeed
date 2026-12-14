define([
    'jquery',
    'Econsor_UpdateChildAttributes/js/attribute-update'
], function ($) {
    return function (widget) {
        $.widget('mage.SwatchRenderer', widget, {
            options: {
                attributeUpdateSelector: '.child-update-frame',
            },
            attributeUpdate: {},
            getProductId: function(){
                let $widget = this,
                    options = _.object(_.keys($widget.optionsMap), {});
                $widget.element.find('.' + $widget.options.classes.attributeClass + '[data-option-selected]').each(function () {
                    let attributeId = $(this).attr('data-attribute-id');

                    options[attributeId] = $(this).attr('data-option-selected');
                });
                return _.findKey($widget.options.jsonConfig.index, options);
            },

            _create: function () {
                this.attributeUpdate = $(this.options.attributeUpdateSelector);
                this._super();
            },

            _OnClick: function ($this, $widget) {
                this._super($this, $widget);
                this._updateProductId($this);
            },

            _OnChange: function ($this, $widget) {

                this._super($this, $widget);
                this._updateProductId($this);
            },
            _updateProductId: function() {
                let productId = this.getProductId(),
                    widget = this.attributeUpdate.data('updatechildattributesAttributeUpdate');


                console.log(productId);
                if (widget !== undefined) {
                    if (productId) {
                        widget.observables.productId(productId);
                    } else {
                        widget.observables.productId(-1);
                    }
                }
            }
        });
        return $.mage.SwatchRenderer;
    };
});
