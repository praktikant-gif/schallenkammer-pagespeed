define([
    'jquery',
    'mage/template',
    'text!Swissup_CheckoutSuccess/template/layout-2.0.html',
    'Magento_Ui/js/modal/modal' // 2.3.3: create 'jquery-ui-modules/widget' dependency
], function ($, mageTmpl, tmplLayout) {
    'use strict';

    /**
     * Listen click on inherit checkbox to enable/disbale layout.
     */
    $('body').on('change', '.config-inherit', (event) => {
        const $layout = $(event.currentTarget)
            .closest('.use-default')
            .siblings('.value')
            .find('.success-page-layout');

        $layout.trigger('changeisinherit');
    });

    $.widget('swissup.checkoutSuccessLayout2', {
        /* used in html template */
        $t: $.mage.__,

        /** @inheritdoc */
        _create: function() {
            const me = this;
            const $el = me.element;
            const loadIframe = (event, builder) => {
                event.preventDefault();
                $el.find('[data-role="spinner"]').show();
                $el.find('iframe').attr('src', me.getIframeSrc({
                    builder: builder,
                    previewObjectId: $el.find('.order-wrapper input').val()
                }));
            }

            me.isInherit = me.options.isInherit;
            me._on({
                'click .button-full-scr': (event) => {
                    event.preventDefault();
                    $('body').toggleClass('success-page-layout--full');
                },
                'click .button-view': (event) => {
                    loadIframe(event, 0);
                },
                'click .button-builder': (event) => {
                    const $toolbar = $el.find('.builder-toolbar');

                    loadIframe(event, 1);
                    $toolbar.find('.actions-view').hide();
                    $toolbar.find('.actions-builder').show();
                },
                'click .button-old-builder': (event) => {
                    const $toolbar = $el.find('.builder-toolbar');
                    const $pageMockup = $el.find('.checkout-success-mockup');

                    event.preventDefault();
                    require(['Swissup_CheckoutSuccess/js/mockup'], () =>  {
                        $pageMockup.checkoutSuccessMockup({
                            containers: this.element.find('textarea').val()
                        });
                    });
                    $toolbar.find('.actions-view').hide();
                    $toolbar.find('.actions-builder').show();
                },
                'click .button-blocks': (event) => {
                    event.preventDefault();
                    me.toggleBuilderBlocks();
                },
                'readyiframe': (event) => {
                    if (me._iframeHasBuilder()) {
                        // Iframe loaded with builder enabled
                        me._initBuilder();
                    }

                    $el.find('[data-role="spinner"]').hide();
                },
                'crossdomainiframe': (event) => {
                    const iframe = event.target;

                    require(['Magento_Ui/js/modal/confirm'], (confirm) => {
                        confirm({
                            title: $.mage.__('Failed'),
                            content: me._iframeHasBuilder() ?
                                $.mage.__('We unable to load real-time builder. Use layout builder instead?') :
                                $.mage.__('We can\'t show requested page here. Can we show it in new tab?'),
                            actions: {
                                confirm: () => {
                                    if (me._iframeHasBuilder())
                                        $('.button-old-builder').trigger('click');
                                    else
                                        window.open(iframe.src, '_blank').focus();
                                }
                            }
                        });
                    });
                    $el.find('[data-role="spinner"]').hide();
                },
                'changeisinherit': (event) => {
                    me.isInherit = !me.isInherit;
                    me.$layout.remove();
                    me.$layout = me._renderLayout();
                },
                'modalclosed .success-page-settings': (event, modal) =>  {},
                'checkoutsuccessmockupchange .checkout-success-mockup': (event) => {
                    const newContainers = $(event.target).checkoutSuccessMockup('getContainers');

                    this.element.find('textarea').val(JSON.stringify(newContainers));
                },
                'checkoutsuccessmockupsettings .checkout-success-mockup': (event) => {
                    const $mockup = $(event.target);
                    const $block = $(event.originalEvent.target).closest('[data-type="block"]');
                    const onSettingsCloseCb = () => {
                        $block.scrollLeft(0);
                        $mockup.trigger('checkoutsuccessmockupchange');
                    };

                    this.openBlockSettings($block, onSettingsCloseCb);
                }
            });

            $el.find('textarea').hide();
            me.$layout = me._renderLayout();
            $el.find('[data-role="spinner"]').hide();
        },

        /**
         * @private
         */
        _renderLayout: function () {
            const $layout = $(mageTmpl(tmplLayout, this));

            $layout.appendTo(this.element);
            $layout.trigger('contentUpdated');

            return $layout;
        },

        _iframeHasBuilder: function () {
            return (this.element.find('iframe').attr('src') || '').indexOf('builder=1') !== -1;
        },

        /**
         * @private
         */
        _initBuilder: function () {
            const me = this;

            var iframe$;

            const _init = () => {
                // Initialize sortable (conatiners with success page blocks).
                iframe$('.checkout-success-container').sortable({
                    connectWith: iframe$('.checkout-success-container'),
                    start: (event, ui) => {
                        // Make placeholder look the same as grabbed element
                        ui.placeholder.html(ui.item.data('empty') ? '' : ui.item.html());
                    },
                    // tolerance: "pointer",
                    update: () => {
                        me.updateContainers();
                    }
                });

                // Initialize draggable (side bar with allowed blocks).
                iframe$('.allowed-blocks [data-type="block"]').draggable({
                  connectToSortable: iframe$('.checkout-success-container'),
                  helper: 'clone',
                  revert: "invalid", // when not dropped, the item will revert back to its initial position
                  start: (event, ui) => {
                    const $orig = iframe$(event.target);

                    // Set width and height for grabbed element.
                    ui.helper.height($orig.height());
                    ui.helper.width($orig.width());

                    // Hide allowed blocks sidebar.
                    me.toggleBuilderBlocks();
                  },
                  stop: (event, ui) => {
                    // Reset width and height of grabbed element.
                    // So when it dropped styles aaplied to it.
                    ui.helper.height('');
                    ui.helper.width('');

                    // Send request to get inserted block content
                    if (ui.helper.parent().length)
                        me.fetchAndReplace(ui.helper);
                    else
                        // It is fix for Magento 2.4.3 and jquery/ui 1.9.2.
                        // For some reason `ui.helper` linked to incorrect element.
                        me.fetchAndReplace(iframe$('.checkout-success-container').find('.ui-draggable'));
                  }
                });

                // Listen for click on delete block button.
                iframe$('body').on('click', '[data-type="block"] .button-delete', (event) => {
                    const $iframeBlock = iframe$(event.target).closest('[data-type="block"]');

                    event.preventDefault()
                    $iframeBlock.hide(300, () => {
                        $iframeBlock.remove();
                        me.updateContainers();
                    })
                });

                 // Listen click on get config button
                iframe$('body').on('click', '[data-type="block"] .button-settings', (event) => {
                    const $iframeBlock = iframe$(event.target).closest('[data-type="block"]');
                    const onSettingsCloseCb = () => {
                        me.updateContainers();
                        me.fetchAndReplace($iframeBlock);
                    };

                    event.preventDefault();
                    me.openBlockSettings($iframeBlock, onSettingsCloseCb);
                });
            }

            this.fetchIframe$().then(($j) => {
                iframe$ = $j;

                if (typeof iframe$.fn.sortable === 'function'
                    && typeof iframe$.fn.draggable === 'function'
                )
                    _init();
                else
                    iframe$('body').on('readytoinitbuilder', _init);
            });
        },

        getIframeSrc: function(params) {
            var src = decodeURI(this.options.iframeSrc);

            $.each(params, (name, value) => {
                src += ((src.indexOf('?') === -1) ? '?' : '&') + `${name}=${value}`;
            });

            return encodeURI(src);
        },

        updateContainers: function () {
            const iframe$ = this.getIframe$();

            var containers = [];

            iframe$('[data-type="container"]').each(function () {
                var children = [];

                iframe$(this).find('[data-type="block"]').each((i, b) => {
                    children.push({
                        name: iframe$(b).data('name'),
                        config: iframe$(b).data('config')
                    });
                });

                containers.push({
                    name: iframe$(this).data('name'),
                    children: children
                });
            });

            this.element.find('textarea').val(JSON.stringify(containers));
        },

        fetchAndReplace: function ($el) {
            const me = this;
            const name = $el.data('name');
            const iframe$ = me.getIframe$();

            const success = (data, textStatus, jqXHR) => {
                const $newBlock = iframe$(data).find(`[data-name="${name}"]`).first();

                $el.replaceWith($newBlock);
                // Trigger mage-init execution.
                iframe$($newBlock.get(0)).trigger('contentUpdated');
                // apply ko binding
                iframe$($newBlock.get(0)).children().applyBindings();
            };

            var requestData = {};

            requestData[$el.data('type')] = name;
            requestData['config'] = $el.data('config');

            // \Magento\Checkout\Controller\Onepage\Success implements HttpGetActionInterface
            // that is why only GET requests allowed.
            return iframe$.ajax({
                    url: me.$layout.find('iframe').get(0)?.contentDocument?.URL,
                    type: 'GET',
                    data: requestData,
                    success: success,
                    showLoader: true
                });
        },

        fetchSettings: function ($el) {
            var requestData = {};

            requestData[$el.data('type')] = $el.data('name');

            return $.ajax({
                    url: this.options.settingsUrl,
                    data: requestData,
                    showLoader: true
                });
        },

        /**
         * @param  {jQuery}   $block
         * @param  {function} onCloseCb
         */
        openBlockSettings: function ($block, onCloseCb) {
            const $settings = $('.success-page-settings');
            const updateModalSettingsFromBlock = () => {
                $.each($block.data('config'), (key, value) => {
                    $settings.find(`[name="${key}"]`).val(value);
                });
            };
            const updateBlock = () => {
                const settings = {};

                $settings.find(':input').serializeArray()
                    .each((item) => { settings[item.name] = item.value; });

                $block.data('config', settings);
                $block.attr('data-config', JSON.stringify(settings));
            };

            this.fetchSettings($block).done((data, textStatus, jqXHR) => {
                $settings.html(data).trigger('openModal');
                updateModalSettingsFromBlock();
                $settings.one('modalclosed', (event, modal) => {
                    updateBlock();
                    onCloseCb && onCloseCb();
                });
            })
        },

        toggleBuilderBlocks: function () {
            const iframe$ = this.getIframe$();

            iframe$ && iframe$('body').toggleClass('show--allowed-blocks');
            this.element.find('.checkout-success-mockup').toggleClass('show--allowed-blocks');
        },

        getIframe$: function () {
            return this.element.find('iframe').get(0)?.contentWindow?.jQuery;
        },

        fetchIframe$: function () {
            const me = this;

            return new Promise(resolve => {
                var intervalId;

                intervalId = setInterval(() => {
                    var $j;

                    if ($j = me.getIframe$()) {
                        resolve($j);
                        clearInterval(intervalId);
                    }
                }, 200);
            });
        }
    });

    return $.swissup.checkoutSuccessLayout2;
});
