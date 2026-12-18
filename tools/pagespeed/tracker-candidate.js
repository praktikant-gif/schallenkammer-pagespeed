define([
    'jquery',
    'underscore',
    'domReady!'
], function ($, _) {
    'use strict';

    $.widget('mirasvit.optimizeJsTrack', {
        options: {
            callbackUrl: '',
            checkUrl:    '',
            layout:      '',
            locale:      '',
            theme:       '',
        },

        urls: [],
        urlsNumber: 0,
        collected: [],

        _create: function () {
            this.knownUrls = new Map();

            $.get(
                this.options.checkUrl,
                {
                    layout: this.options.layout,
                    locale: this.options.locale,
                    theme:  this.options.theme
                },
                (result) => {
                    this.collected = result.collected;
                    this.knownUrls.clear();
                }
            )

            setInterval(function () {
                this.callback();
            }.bind(this), 1000);
        },

        callback: function () {
            this.urls = _.keys(require.s.contexts._.urlFetched).filter((url) => {
                if (!url.length) {
                    return false;
                }

                if (!this.knownUrls.has(url)) {
                    const collected = this.collected.some((filename) => url.indexOf(filename) >= 0);
                    this.knownUrls.set(url, collected);
                }

                return !this.knownUrls.get(url);
            });

            if (_.size(this.urls) && _.size(this.urls) > this.urlsNumber) {
                this.urlsNumber = _.size(this.urls);

                $.ajax({
                    type: "POST",
                    url: this.options.callbackUrl,
                    global: false, // prevents message updates after this call
                    data: {
                        layout: this.options.layout,
                        urls:   this.urls
                    },
                });
            }
        },
    });

    return $.mirasvit.optimizeJsTrack;
});
