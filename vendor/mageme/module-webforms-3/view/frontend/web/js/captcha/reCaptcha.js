define(
    [
        'webformsCaptcha'
    ], function (Captcha) {
        'use strict';

        return Captcha.extend({

            defaults: {
                template: 'MageMe_WebForms/captcha/reCaptcha',
                version: '3',
                position: 'inline',
                theme: 'standard',
                render: 'explicit',
                action: 'webforms',
                checkboxChallenge: false
            },

            /**
             * Checking that reCAPTCHA is invisible type
             * @returns {Boolean}
             */
            getIsInvisibleRecaptcha: function () {
                return this.version === '3';
            },

            /**
             *
             * @returns {boolean}
             */
            isEnterprise: function () {
                return this.version === 'enterprise';
            },

            /**
             * Render reCAPTCHA
             */
            renderCaptcha: function () {
                let captcha;
                try {
                    captcha = this.getCaptchaObject();
                } catch {
                    captcha = false;
                }
                if (captcha && captcha.render) { // Check if reCAPTCHA is already loaded
                    this.initCaptcha();
                } else { // Wait for reCAPTCHA to be loaded
                    window.addEventListener(this.captchaReadyEvent, function() {
                        this.initCaptcha();
                    }.bind(this));
                }
            },

            getPositionClass: function () {
                return `recaptcha-position-${this.position}`;
            },

            /**
             * Initialize reCAPTCHA after first rendering
             */
            initCaptcha: function () {
                const captcha = this.getCaptchaObject();
                const params = {theme: this.theme, sitekey: this.publicKey};

                // Handle Enterprise with checkbox challenge
                if (this.isEnterprise() && this.checkboxChallenge) {
                    params.size = 'normal';
                    params.callback = this.saveToken.bind(this);
                } else if (this.isEnterprise() && !this.checkboxChallenge) {
                    // Enterprise invisible mode
                    params.size = 'invisible';
                } else if (this.getIsInvisibleRecaptcha()) {
                    params.size = 'invisible';
                } else {
                    params.callback = this.saveToken.bind(this);
                }

                const self = this;
                captcha.ready(function () {
                    const captchaDivs = document.querySelectorAll('[class="recaptcha-container"]');
                    for (let i = 0; i < captchaDivs.length; i++) {
                        try {
                            const cid = captcha.render(captchaDivs[i], params);
                            captchaDivs[i].setAttribute('cid', cid);
                        } catch (e) { /* recaptcha was already rendered */ }
                    }

                    window.addEventListener('mm-form-captcha-promise', (e) => {
                        let cid = null;
                        let form = null;
                        if (e && e.detail) {
                            cid = e.detail.cid;
                            form = e.detail.form;
                        }
                        if (typeof cid === "undefined" || cid === null) {
                            return;
                        }
                        if (typeof form === "undefined" || form === null) {
                            return;
                        }
                        captcha.reset(cid);
                        form.setCaptchaPromise(self.getToken.bind(self), self);
                    });

                    window.addEventListener('mm-form-captcha-reload', (e) => {
                        let cid = null;
                        if (e && e.detail) {
                            cid = e.detail.cid;
                        }
                        if (typeof cid === "undefined" || cid === null) {
                            return;
                        }
                        captcha.reset(cid);
                    });
                });
            },

            getToken: function (cid, form) {
                const captcha = this.getCaptchaObject();
                switch (this.version) {
                    case '3': {
                        return captcha.execute(cid);
                    }
                    case 'enterprise': {
                        // If checkbox challenge is enabled, handle it like v2
                        if (this.checkboxChallenge) {
                            return new Promise(async (resolve, reject) => {
                                const token = form.controls.form.querySelector(`[name="${this.responseFieldName}"]`);
                                if (token) {
                                    resolve(token.value);
                                }
                                resolve('');
                            });
                        }
                        return captcha.execute(cid, {action: this.action});
                    }
                    default: {
                        return new Promise(async (resolve, reject) => {
                            const token = form.controls.form.querySelector(`[name="${this.responseFieldName}"]`);
                            if (token) {
                                resolve(token.value);
                            }
                            resolve('');
                        });
                    }
                }
            },

            saveToken: function (token) {
                const rFields = document.querySelectorAll(`[name="${this.responseFieldName}"]`);
                for (let i = 0; i < rFields.length; i++) {
                    rFields[i].value = token;
                }
            },

            addCaptchaScriptTag: function () {
                if (!document.getElementById(this.scriptId)) {
                    const script = document.createElement('script');
                    const firstScriptTag = document.getElementsByTagName('script')[0];
                    const api = this.isEnterprise() ? 'enterprise' : 'api';

                    script.async = true;
                    script.defer = true;

                    script.src = `https://www.google.com/recaptcha/${api}.js?onload=${this.globalOnLoadCallback}&render=${this.render}`;
                    if (this.languageCode) {
                        script.src += `&hl=${this.languageCode}`
                    }
                    if (this.position) {
                        script.src += `&badge=${this.position}`
                    }
                    firstScriptTag.parentNode.insertBefore(script, firstScriptTag);
                }
                this.scriptExists = true;
            },

            getCaptchaObject: function () {
                return this.isEnterprise() ? window.grecaptcha.enterprise : window.grecaptcha;
            }
        });
    });