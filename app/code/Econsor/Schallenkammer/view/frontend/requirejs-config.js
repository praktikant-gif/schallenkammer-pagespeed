var config = {
    config: {
        mixins: {
            // Existing mixin for price box
            'Magento_Catalog/js/price-box': {
                'Econsor_Schallenkammer/js/price-box': true
            },

            // ✅ Existing mixin to refresh payment methods when company changes
            'Magento_Checkout/js/view/payment/list': {
                'Econsor_Schallenkammer/js/mixin/company-check': true
            }
        }
    },

    // ✅ Add the new script dependency so it always loads
    // deps: [
    //     'Econsor_Schallenkammer/js/company-sync'
    // ]
};
