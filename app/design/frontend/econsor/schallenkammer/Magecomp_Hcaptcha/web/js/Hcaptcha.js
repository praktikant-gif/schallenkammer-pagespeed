'use strict';

define(
    [
        'uiComponent',
        'jquery',
        'ko',
        'Magecomp_Hcaptcha/js/registry'
    ],
    function (Component, $, ko, registry, undefined) {

        return Component.extend({

            defaults: {
                template: 'Magecomp_Hcaptcha/Hcaptcha',
                hCaptchaId: 'magecomp-hcaptcha'
            },
            _isApiRegistered: undefined,

            initialize: function () {
                this._super();
                if (!(this.settings && this.settings.enabled && this.settings.enabled[this.zone] === false)) {
                    this._loadApi();
                }
            },

            /**
             *
             * @private
             */
            _loadApi: function () {
                var element, scriptTag;

                if (this._isApiRegistered !== undefined) {
                    if (this._isApiRegistered === true) {
                        $(window).trigger('hcaptchaapiready');
                    }

                    return;
                }
                this._isApiRegistered = false;

                // global function
                window.globalOnHcaptchaOnLoadCallback = function() {
                    this._isApiRegistered = true;
                    $(window).trigger('hcaptchaapiready');
                }.bind(this);

                element   = document.createElement('script');
                scriptTag = document.getElementsByTagName('script')[0];

                element.async = true;
                element.src = 'https://hcaptcha.com/1/api.js?onload=globalOnHcaptchaOnLoadCallback&render=explicit';

                scriptTag.parentNode.insertBefore(element, scriptTag);

            },

            /**
             *
             * @returns {Boolean}
             */
            getIsVisible: function () {
                return this.settings.enabled[this.zone];
            },

            /**
             *
             * @returns {Boolean}
             */
            getIsInvisibleHcaptcha: function () {
                return this.settings.size === 'invisible';
            },

            /**
             *
             * @param {String} token
             */
            hcaptchaCallback: function (token) {
                if (this.settings.size === 'invisible') {
                    this.tokenField.value = token;
                    this.$parentForm.submit();
                }
            },

            /**
             *
             */
            initCaptcha: function () {
                var me = this,
                    $parentForm,
                    $wrapper,
                    $hCaptcha,
                    widgetId,
                    listeners;

                if (this.captchaInitialized) {
                    return;
                }

                this.captchaInitialized = true;


                $wrapper = $('#' + this.getHcaptchaId() + '-wrapper');
                $hCaptcha = $wrapper.find('.hcaptcha');
                $hCaptcha.attr('id', this.getHcaptchaId());

                $parentForm = $wrapper.parents('form');
                me = this;

                // eslint-disable-next-line no-undef

                widgetId = hcaptcha.render(this.getHcaptchaId(), {
                    'sitekey': this.settings.siteKey,
                    'theme': this.settings.theme,
                    'size': this.settings.size,
                    'badge': this.badge ? this.badge : this.settings.badge,
                    'callback': function (token) { // jscs:ignore jsDoc
                        me.hcaptchaCallback(token);
                        me.validateHcaptcha(true);
                    },
                    'expired-callback': function () {
                        me.validateHcaptcha(false);
                    }
                });

                if (this.settings.size === 'invisible' && $parentForm.length > 0) {
                    $parentForm.submit(function (event) {
                        if (!me.tokenField.value) {
                            // eslint-disable-next-line no-undef
                            hcaptcha.execute(widgetId);
                            event.preventDefault(event);
                            event.stopImmediatePropagation();
                        }
                    });

                    // Move our (last) handler topmost. We need this to avoid submit bindings with ko.
                    listeners = $._data($parentForm[0], 'events').submit;
                    listeners.unshift(listeners.pop());

                    // Create a virtual token field
                    this.tokenField = $('<input type="text" name="token" style="display: none" />')[0];
                    this.$parentForm = $parentForm;
                    $parentForm.append(this.tokenField);
                } else {
                    this.tokenField = null;
                }

                registry.ids.push(this.getHcaptchaId());
                registry.captchaList.push(widgetId);
                registry.tokenFields.push(this.tokenField);

            },


            validateHcaptcha: function(state){
                return $(document).find('input[type=checkbox].required-captcha').prop( "checked", state );
            },


            renderHcaptcha: function () {
                var me = this;

                if (window.hcaptcha && window.hcaptcha.render) {
                    me.initCaptcha();
                } else {
                    $(window).on('hcaptchaapiready', function () {
                        me.initCaptcha();
                    });
                }
            },

            getHcaptchaId: function () {
                return this.hCaptchaId;
            }
        });
    }
);
