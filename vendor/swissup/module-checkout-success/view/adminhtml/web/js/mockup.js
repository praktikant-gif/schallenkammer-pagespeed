define([
    'jquery',
    'mage/template',
    'text!Swissup_CheckoutSuccess/template/mockup.html',
    'jquery-ui-modules/sortable',
    'jquery-ui-modules/draggable'
], function ($, template, tmplMockup) {
    'use strict';

    $.widget('swissup.checkoutSuccessMockup', {
        /** @inheritdoc */
        _create: function() {
            const containers = JSON.parse(this.options.containers);

            this.element.siblings().hide();
            this.element.show();
            this._initMockCanvas();
            this._initSortable();
            this._initDraggable();

            this._on({
                'click .button-delete': (event) => {
                    event.preventDefault();
                    $(event.target).closest('[data-type="block"]').remove();
                    this._trigger('change');
                },
                'click .button-settings': (event) => {
                    event.preventDefault();
                    this._trigger('settings', event);
                }
            });
        },

        _initMockCanvas: function () {
            this.element.append(template(tmplMockup, {
                availableBlocks: JSON.parse($('#available-blocks').text()),
                containers: JSON.parse(this.options.containers),
                $t: $.mage.__
            }));
        },

        _initDraggable: function () {
            this.element.find('[data-name="available"] [data-type="block"]').draggable({
                connectToSortable: this.element.find('[data-type="container"]:not([data-name="available"])'),
                handle: '.handle',
                helper: 'clone',
                revert: 'invalid', // when not dropped, the item will revert back to its initial position
                revertDuration: 200,
                stop: () => { this._trigger('change'); }
            });
        },

        _initSortable: function () {
            this.element.find('[data-type="container"]:not([data-name="available"])').sortable({
                connectWith: this.element.find('[data-type="container"]:not([data-name="available"])'),
                handle: '.handle',
                revert: 200,
                start: (event, ui) => {
                    // Make placeholder look the same as grabbed element
                    ui.placeholder.html(ui.item.html());
                },
                stop: () => { this._trigger('change'); }
            });
        },

        getContainers: function () {
            const containers = [];

            $('[data-type="container"]:not([data-name="available"])').each((index, container) => {
                const name = $(container).data('name');
                const blocks = [];

                $(container).children().each((index, block) => {
                    blocks.push({
                        name: $(block).data('name'),
                        config: $(block).data('config') || {}
                    });
                });
                containers.push({ name : name, children: blocks });
            });

            return containers;
        }
    });

    return $.swissup.checkoutSuccessMockup;
});
