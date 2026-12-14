var config = {
    config: {
        mixins: {
            // Process json response
            'Magento_Checkout/js/model/error-processor': {
                'Swissup_AddressValidation/js/error-processor-mixin': true
            },
            'Magento_Checkout/js/model/shipping-save-processor/payload-extender': {
                'Swissup_AddressValidation/js/shipping-payload-extender-mixin': true
            }
        }
    }
};
