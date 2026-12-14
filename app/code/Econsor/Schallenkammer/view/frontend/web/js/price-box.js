define([
    'jquery',
    'mage/translate',
    'Magento_Catalog/js/price-utils',
    'underscore',
    'mage/template',
    'jquery/ui'
], function ($, $t, utils, _, mageTemplate)
{
    'use strict';

    return function (widget)
    {
        $.widget('mage.priceBox', widget,
            {
                reloadPrice: function reDrawPrices() {
                    var priceFormat = (this.options.priceConfig && this.options.priceConfig.priceFormat) || {},
                        priceTemplate = mageTemplate(this.options.priceTemplate);

                    _.each(this.cache.displayPrices, function (price, priceCode) {

                        price.final = _.reduce(price.adjustments, function (memo, amount) {
                            return memo + amount;
                        }, price.amount);

                        price.formatted = utils.formatPrice(price.final, priceFormat);

                        $('[data-price-type="' + priceCode + '"]', this.element).html('<span class="price-label">' + $t('Ab') + '</span>' + priceTemplate({
                            data: price
                        }) + '<span class="tax-label">' + ((priceCode.includes('base')) ? $t('zzgl.') : $t('inkl.')) + ' ' + $t('MwSt.') + '</span>');
                    }, this);
                }
            });
        return $.mage.priceBox;
    }
});
