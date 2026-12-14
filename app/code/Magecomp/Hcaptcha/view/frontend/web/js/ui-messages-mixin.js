
'use strict';

define(['Magecomp_Hcaptcha/js/registry'], function (registry) {

return function (originalComponent) {
    return originalComponent.extend({
        /**
         * Initialize reset on messages
         * @returns {initialize}
         */
        initialize: function () {
            this._super();

            this.messageContainer.errorMessages.subscribe(function () {
                var
                    i,
                    captchaList = registry.captchaList(),
                    tokenFieldsList = registry.tokenFields();

                for (i = 0; i < captchaList.length; i++) {
                    // eslint-disable-next-line no-undef
                    hcaptcha.reset(captchaList[i]);

                    if (tokenFieldsList[i]) {
                        tokenFieldsList[i].value = '';
                    }
                }
            }, null, 'arrayChange');

            return this;
        }
    });
};
});
