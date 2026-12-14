/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

/* global setLocation */
define([
    'Magento_Ui/js/modal/confirm',
    'mageUtils',
    'mage/dataPost'
], function (confirm, utils, dataPost) {
    'use strict';

    /**
     * Set of a temporary methods used to provide
     * backward compatibility with a legacy code.
     */
    window.setLocation = function (url) {
        window.location.href = url;
    };

    /**
     * Helper for onclick action.
     * @param {String} message
     * @param {String} url
     * @param {Object} postData
     * @returns {Boolean}
     */
    window.deleteConfirm = function (message, url, postData) {
        confirm({
            content: message,
            actions: {
                /**
                 * Confirm action.
                 */
                confirm: function () {
                    if (postData !== undefined) {
                        postData.action = url;
                        dataPost().postData(postData);
                    } else {
                        setLocation(url);
                    }
                }
            }
        });

        return false;
    };

    window.selectSourceStore = function (message, url, source, postData) {
        var selectedCategorySourceLang = document.querySelector('select[name="category_translate_source"]');
        var selectedProductSourceLang = document.querySelector('select[name="product[translate_source]"]');

        var selectedValue = 0;

        if (selectedCategorySourceLang) {
            selectedValue = selectedCategorySourceLang.value;
        } else if (selectedProductSourceLang) {
            selectedValue = selectedProductSourceLang.value;
        } else {
            selectedValue = source;
        }

        if (selectedValue) {
            url = url + 'source/' + selectedValue;
            if (postData !== undefined) {
                postData.action = url;
                dataPost().postData(postData);
            } else {
                setLocation(url);
            }
        }

        return false;
    };

    window.selectSourceStoreMassAction = function (url, html,postData) {
        confirm({
            content: html,
            actions: {
                /**
                 * Confirm action.
                 */
                confirm: function () {
                    if (document.getElementsByClassName('translation-source').length) {
                        let source = document.getElementsByClassName('translation-source')[0].value;
                        if(source){
                            url = url+'source/'+source;
                        }
                    }   
                    utils.submit({
                        url: url,
                        data: postData
                    });
                }
            }
        });

        return false;
    };

    /**
     * Helper for onclick action.
     * @param {String} message
     * @param {String} url
     * @returns {Boolean}
     */
    window.confirmSetLocation = window.deleteConfirm;
});
