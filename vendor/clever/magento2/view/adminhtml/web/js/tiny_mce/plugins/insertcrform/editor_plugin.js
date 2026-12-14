/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 *

 /* global tinymce, widgetTools, jQuery, Base64 */
/* eslint-disable strict */

(function () {
        let version = tinymce.majorVersion === '5' ? tinymce.majorVersion: '<5';
        let addButtonHandler = function (ed, url) {
            let handlers = {
                '<5': function () {
                    ed.addButton('insertcrform', {
                        title: [ed.settings.magentoPluginsOptions.insertcrform.title],
                        cmd: 'mceShowPopup',
                        image: url + ed.settings.magentoPluginsOptions.insertcrform.img,
                    });
                },
                '5': function () {
                    ed.ui.registry.addButton('insertcrform', {
                        title: [ed.settings.magentoPluginsOptions.insertcrform.title],
                        cmd: 'mceShowPopup',
                        image: url + ed.settings.magentoPluginsOptions.insertcrform.img,
                        onAction:function (){ed.execCommand('mceShowPopup', true)}
                    })
                }
            };
            handlers[version]();
        }

        let popUpHandler = function (ed) {
            let handlers = {
                '<5': function () {
                    ed.windowManager.open({
                        title: ed.settings.magentoPluginsOptions.insertcrform.title,
                        body: [
                            {
                                type: 'listbox',
                                name: 'crform',
                                label: ed.settings.magentoPluginsOptions.insertcrform.label,
                                values: JSON.parse(ed.settings.magentoPluginsOptions.insertcrform.source),
                            },
                        ],
                        onsubmit: function (e) {
                            ed.focus();
                            const content =
                                `{{widget type="${ed.settings.magentoPluginsOptions.insertcrform.widgetCode}" ${ed.settings.magentoPluginsOptions.insertcrform.widgetField}="${e.data.crform}"}}`;
                            ed.selection.setContent(content);
                        },
                        width: 400,
                        height: 100,
                    });
                },
                '5': function () {
                    ed.windowManager.open({
                        title: ed.settings.magentoPluginsOptions.insertcrform.title,
                        body: {
                            type: 'panel',
                            items: [
                                {
                                    type: 'selectbox',
                                    name: 'crform',
                                    label: ed.settings.magentoPluginsOptions.insertcrform.label,
                                    items: JSON.parse(ed.settings.magentoPluginsOptions.insertcrform.source),
                                }
                            ]
                        },
                        buttons: [
                            {
                                type: 'submit',
                                text: '✓',
                                primary: true
                            },
                            {
                                type: 'cancel',
                                text: 'x',
                                primary: true
                            }
                        ],
                        onSubmit: function (e) {
                            ed.focus();
                            const content =
                                `{{widget type="${ed.settings.magentoPluginsOptions.insertcrform.widgetCode}" ${ed.settings.magentoPluginsOptions.insertcrform.widgetField}="${e.getData().crform}"}}`;
                            ed.selection.setContent(content);
                        },
                        width: 400,
                        height: 100,
                    })
                }
            };
            handlers[version]();
        }
        tinymce.create('tinymce.plugins.InsertCRForm', {
            /**
             * @param {tinymce.Editor} ed Editor instance that the plugin is initialized in.
             * @param {string} url Absolute URL to where the plugin is located.
             */
            init: function (ed, url) {
                var t = this;
                t.editor = ed;
                ed.addCommand('mceShowPopup', t.showPopup, t);
                addButtonHandler(ed, url)
            },

            /**
             * @return {Object}
             */
            getInfo: function () {
                return {
                    longname: ed.settings.magentoPluginsOptions.insertcrform.info.longname,
                    author: ed.settings.magentoPluginsOptions.insertcrform.info.author,
                    authorurl: ed.settings.magentoPluginsOptions.insertcrform.info.authorurl,
                    infourl: ed.settings.magentoPluginsOptions.insertcrform.info.infourl,
                    version: ed.settings.magentoPluginsOptions.insertcrform.info.version,
                };
            },

            showPopup: function () {
                popUpHandler(this.editor)
            },
        });

        // Register plugin
        tinymce.PluginManager.add('insertcrform', tinymce.plugins.InsertCRForm);
    }
)();