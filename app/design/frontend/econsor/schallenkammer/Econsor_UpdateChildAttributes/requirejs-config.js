var config = {
    config: {
        mixins: {
            'Magento_ConfigurableProduct/js/configurable': {
                'Econsor_UpdateChildAttributes/js/configurable/productid-provider-mixin': true
            },
            'Magento_Swatches/js/swatch-renderer': {
                'Econsor_UpdateChildAttributes/js/swatch-renderer/productid-provider-mixin': true
            },
            'Econsor_UpdateChildAttributes/js/attribute-update': {
                'Econsor_UpdateChildAttributes/js/attribute-update-mixin': true
            }
        }
    }
}
