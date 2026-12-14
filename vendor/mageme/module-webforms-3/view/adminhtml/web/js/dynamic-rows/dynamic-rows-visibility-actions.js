define([
    'jquery',
    'Magento_Ui/js/dynamic-rows/dynamic-rows'
], function ($, dynamicRows) {
    return dynamicRows.extend({
        initialize: function () {
            this._super();
            console.log('test');

            return this;
        },


        /**
         * Show element.
         *
         * @returns {this} Chainable.
         */
        show: function () {
            this.visible(true);

            return this;
        },

        /**
         * Hide element.
         *
         * @returns {this} Chainable.
         */
        hide: function () {
            this.visible(false);

            return this;
        },
    });
});
