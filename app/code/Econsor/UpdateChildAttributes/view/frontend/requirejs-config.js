var config = {
    config: {
        mixins: {
            'Magento_ConfigurableProduct/js/configurable': {
                'Econsor_UpdateChildAttributes/js/configurable/productid-provider': true
            },
            'Magento_Swatches/js/swatch-renderer': {
                'Econsor_UpdateChildAttributes/js/swatch-renderer/productid-provider': true
            },
        }
    }
}
