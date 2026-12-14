define(
    [
        'webformsCaptcha',
        'jquery'
    ], function (Captcha, $) {
        'use strict';

        return Captcha.extend({

            defaults: {
                template: 'MageMe_WebForms/captcha/hCaptcha',
                size: 'normal',
                theme: 'light',
                render: 'explicit'
            },

            // PAGESPEED: Defer hCaptcha inside the contact popup.
            _loadApi: function () {
                var self = this;
                var popup = document.getElementById('contact-popup-modal');
                var container = document.getElementById(
                    'captcha-container-' + this.name
                );

                if (!popup || !container || !popup.contains(container)) {
                    return Captcha.prototype._loadApi.call(this);
                }

                if (popup.getClientRects().length &&
                    window.getComputedStyle(popup).visibility === 'visible') {
                    return Captcha.prototype._loadApi.call(this);
                }

                if (this._pagespeedWaiting) {
                    return;
                }

                this._pagespeedWaiting = true;

                var events = 'modalopened.pagespeedHcaptcha ' +
                    'focusin.pagespeedHcaptcha ' +
                    'pointerdown.pagespeedHcaptcha';

                var start = function () {
                    $(popup).off(events, start);
                    self._pagespeedWaiting = false;
                    Captcha.prototype._loadApi.call(self);
                };

                $(popup).on(events, start);
            },

            isInvisible: function () {
                return this.size === 'invisible';
            },

            renderCaptcha: function () {
                if (window.hcaptcha && window.hcaptcha.render) {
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
                const captchaDivs = document.querySelectorAll('[class="hcaptcha-container"]');
                for (let i = 0; i < captchaDivs.length; i++) {
                    try {
                        const cid = captcha.render(captchaDivs[i], params);
                        captchaDivs[i].setAttribute('cid', cid);
                    } catch (e) { /* captcha was already rendered */ }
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

                    script.src = `https://js.hcaptcha.com/1/api.js?onload=${this.globalOnLoadCallback}&render=${this.render}`;
                    if (this.languageCode) {
                        script.src += `&hl=${this.languageCode}`
                    }
                    firstScriptTag.parentNode.insertBefore(script, firstScriptTag);
                }
                this.scriptExists = true;
            },

            getCaptchaObject: function () {
                return window.hcaptcha;
            }
        });
    });