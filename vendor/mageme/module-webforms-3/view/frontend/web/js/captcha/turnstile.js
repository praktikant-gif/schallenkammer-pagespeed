define(
    [
        'webformsCaptcha'
    ], function (Captcha) {
        'use strict';

        return Captcha.extend({

            defaults: {
                template: 'MageMe_WebForms/captcha/turnstile',
                size: 'normal',
                theme: 'auto',
                render: 'explicit'
            },

            isInvisible: function () {
                return this.size === 'invisible';
            },

            renderCaptcha: function () {
                if (window.turnstile && window.turnstile.render) {
                    this.initCaptcha();
                } else {
                    window.addEventListener(this.captchaReadyEvent, function() {
                        this.initCaptcha();
                    }.bind(this));
                }
            },

            /**
             * Initialize CAPTCHA after first rendering
             */
            initCaptcha: function () {
                const captcha = this.getCaptchaObject();
                const params = {theme: this.theme, sitekey: this.publicKey, size: this.size};
                if (!this.isInvisible()) {
                    params.callback = this.saveToken.bind(this);
                }
                const self = this;
                const captchaDivs = document.querySelectorAll('[class="turnstile-container"]');
                for (let i = 0; i < captchaDivs.length; i++) {
                    let cid = captchaDivs[i].getAttribute('cid');
                    if (cid) {
                        captcha.reset(cid);
                    } else {
                        try {
                            cid = captcha.render(captchaDivs[i], params);
                            captchaDivs[i].setAttribute('cid', cid);
                        } catch (e) { /* captcha was already rendered */
                        }
                    }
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
            },

            getToken: function (cid, form) {
                const captcha = this.getCaptchaObject();
                if (this.isInvisible()) {
                    return captcha.execute(cid, { async: true }).then(response => (typeof response === 'object' && response !== null) ? response.response : response);
                } else {
                    return new Promise(async (resolve, reject) => {
                        const token = form.controls.form.querySelector(`[name="${this.responseFieldName}"]`);
                        if (token) {
                            resolve(token.value);
                        }
                        resolve('');
                    });
                }
            },

            saveToken: function (response) {
                let token = response;
                if (typeof response === 'object' && response !== null) {
                    token = response.response;
                }
                const rFields = document.querySelectorAll(`[name="${this.responseFieldName}"]`);
                for (let i = 0; i < rFields.length; i++) {
                    rFields[i].value = token;
                }
            },

            addCaptchaScriptTag: function () {
                if (!document.getElementById(this.scriptId)) {
                    const script = document.createElement('script');
                    const firstScriptTag = document.getElementsByTagName('script')[0];

                    script.async = true;
                    script.defer = true;

                    script.src = `https://challenges.cloudflare.com/turnstile/v0/api.js?onload=${this.globalOnLoadCallback}&render=${this.render}`;
                    if (this.languageCode) {
                        script.src += `&hl=${this.languageCode}`
                    }
                    firstScriptTag.parentNode.insertBefore(script, firstScriptTag);
                }
                this.scriptExists = true;
            },

            getCaptchaObject: function () {
                return window.turnstile;
            }
        });
    });