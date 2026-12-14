var config = {
    map: {
        '*':{
            categoryJs:'js/category',
            categoryModal:'js/categoryModal',
            scrollSmooth:'js/scrollSmooth',
            scrollToTop:'js/scrolltotop',
            scrollToVideo:'js/scrolltovideo',
            customJs:'js/customModules'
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
      },
      'customJs':{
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
