define([
    'jquery'
], function ($) {
    'use strict';

    return function (target) {
        let lastValue = '';

        $(document).on('keyup change', 'input[name="company"]', function () {
            var newVal = $(this).val();

            // if (newVal === lastValue || newVal === '' || newVal === null || newVal === ' ') {
            //     console.log('[CompanyHotfix] No significant company change detected, skipping postcode trigger');
            //     return; // no change
            // }

            lastValue = newVal;
            console.log('[CompanyHotfix] Company changed -> triggering postcode change event');

            // 🔥 Trigger a "change" on postcode to force payment method refresh
            var postcodeInput = $('input[name="postcode"]');
            if (postcodeInput.length) {
                if(postcodeInput.val() === '') {
                    postcodeInput.val(' ');
                }else {
                    postcodeInput.val('');
                }
                postcodeInput.trigger('change');
            }
        });

        return target;
    };
});
