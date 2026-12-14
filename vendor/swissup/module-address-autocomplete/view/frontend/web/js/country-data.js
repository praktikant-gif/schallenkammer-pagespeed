define([
    'underscore',
    'Magento_Customer/js/customer-data'
], function (_, customerData) {
    'use strict';

    var countryData = customerData.get('directory-data');

    if (_.isEmpty(countryData())) {
        customerData.reload(['directory-data'], false);
    }

    return countryData;
});
