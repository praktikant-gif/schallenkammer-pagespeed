var config = {
    map: {
        '*':{
            categoryJs:'js/category',
            categoryModal:'js/categoryModal',
            scrollSmooth:'js/scrollSmooth',
            scrollToTop:'js/scrolltotop',
            scrollToVideo:'js/scrolltovideo',
            forceOrderFallback: 'Magento_Checkout/js/force-order-fallback'
         }
        },
    shim:{
     'categoryJs':{
      deps: ['jquery']
      },
      'categoryModal':{
      deps: ['jquery']
      },
      'scrollSmooth':{
      deps: ['jquery']
      },
      'scrollToTop':{
      deps: ['jquery']
      },
      'scrollToVideo':{
      deps: ['jquery']
      }
     },
    deps: [
    'js/categoryModal'
    ],
    deps: [
    'js/scrollSmooth'
    ],
    deps: [
        'js/scrolltotop'
    ],
    deps: [
    'js/scrolltovideo'
    ]
};
