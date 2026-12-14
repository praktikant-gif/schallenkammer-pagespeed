define([
    'jquery',
    'uiComponent'
], function ($, Component) {
    'use strict';
    
    return Component.extend({
        initialize: function () {
            this._super();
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
        }
    });
});