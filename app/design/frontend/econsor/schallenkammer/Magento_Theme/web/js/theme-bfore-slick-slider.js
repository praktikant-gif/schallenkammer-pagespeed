/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

define([
    'jquery',
    'mage/smart-keyboard-handler',
    'mage/mage',
    'domReady!'
], function ($, keyboardHandler) {
    'use strict';

    $('.cart-summary').mage('sticky', {
        container: '#maincontent'
    });

    $('.custom-header-links .custom-header-links-content .custom-link.account-link').clone().appendTo('#store\\.links');
    $('#store\\.links li a').each(function () {
        var id = $(this).attr('id');

        if (id !== undefined) {
            $(this).attr('id', id + '_mobile');
        }
    });

    keyboardHandler.apply();

    console.log('loaded from theme.js file');
    $(document).on('click', '.showmorelink', function() {
        $('.more-content-section').addClass('showsec');
        $(this).removeClass('show');
        $('.hidemorelink').addClass('show');
    });
    $(document).on('click', '.hidemorelink', function() {
        $('.more-content-section').removeClass('showsec');
        $(this).removeClass('show');
        $('.showmorelink').addClass('show');
    });
});
