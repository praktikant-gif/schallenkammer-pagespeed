var config = {
    config: {
        mixins: {
            'mage/validation': {
                'MageMe_WebForms/js/validation' : false
            }
        }
    },
    map: {
        '*': {
            webformsRegion: 'MageMe_WebForms/js/region',
        }
    },
    paths: {
        colpick: 'MageMe_WebForms/js/colpick'
    },
    deps: [
        'MageMe_WebForms/js/validation',
    ]

};
