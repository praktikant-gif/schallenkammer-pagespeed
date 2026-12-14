define([
    'Magento_Ui/js/form/element/abstract'
], function (Abstract) {
    'use strict';

    return Abstract.extend({
        defaults: {
            imports: {
                iconAlt: '${ $.provider }:data.icon_alt'
            },
            exports: {
                iconAlt: '${ $.provider }:data.icon_alt'
            },

        },

        initialize: function () {
            this._super();
            return this;
        },

        onUpdate: function () {
            this._super();
            this.makeAltKey();
        },

        makeAltKey: function () {
            var name;
            name = this.value();
            if ((typeof this.iconAlt === 'undefined' || this.iconAlt === '') && name !== '') {
                name = name.replace(/\s+/g, '-').toLowerCase().replace(/[^a-z0-9-_]+/g,'');
                if (name.length > 250) {
                    name = name.substr(0,249);
                }
                this.set('iconAlt', name);
            }
        }
    });
});
