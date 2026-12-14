/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

define([
    'jquery',
    'uiComponent',
    'escaper'
], function ($, Component, escaper) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Magento_Checkout/summary/item/details',
            allowedTags: ['b', 'strong', 'i', 'em', 'u']
        },

        /**
         * @param {Object} quoteItem
         * @return {String}
         */
        getNameUnsanitizedHtml: function (quoteItem) {
            let options = JSON.parse(quoteItem['options']);
            let itemId = quoteItem['item_id']
            let items = window.checkoutConfig['quoteItemData'];
            let sku = null;
            if(typeof items !=="undefined")
            {
                for(let i=0; i<items.length; i++)
                {
                    if(items[i].item_id==itemId)
                    {
                        sku = items[i].sku;
                        break;
                    }
                }

                for( let i=0; i<options.length; i++)
                {
                    if(options[i].label=='Artikelnummer')
                    {
                        options[i].value = sku;
                    }
                }

                quoteItem['options'] = JSON.stringify(options);



            }

            var txt = document.createElement('textarea');

            txt.innerHTML = quoteItem.name;

            return escaper.escapeHtml(txt.value, this.allowedTags);
        },

        /**
         * @param {Object} quoteItem
         * @return {String}Magento_Checkout/js/region-updater
         */
        getValue: function (quoteItem) {
            return quoteItem.name;
        },

        formatNumbers: function(optionValue) {
            if (Number(optionValue)) {
                optionValue = Number(optionValue).toLocaleString('de-DE');
                return optionValue;
            }else{
                return optionValue;
            }
        }
    });
});
