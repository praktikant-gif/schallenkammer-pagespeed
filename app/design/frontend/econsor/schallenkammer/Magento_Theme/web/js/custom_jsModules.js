define([
    'jquery'
], function ($) {
    'use strict';
    console.log('loaded from theme');
    $(document).on('click', '.showmorelink', function() {
        $('.more-content-section').addClass('show');
        $(this).removeClass('show');
        $('.hidemorelink').addClass('show');
    });
    $(document).on('click', '.hidemorelink', function() {
        $('.more-content-section').removeClass('show');
        $(this).removeClass('show');
        $('.showmorelink').addClass('show');
    });
});