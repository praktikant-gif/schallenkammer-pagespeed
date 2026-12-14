require([
    'jquery',
    'Magento_Checkout/js/model/full-screen-loader'
], function ($, fullScreenLoader) {
    'use strict';

    console.log('[ForceOrder-Fallback] ✅ Script loaded, waiting for user action.');

    var errorCaptured = false;

    $(document).on('click', '#checkout-payment-method-load button.checkout, .unzerUI.button', function () {
        console.log('[ForceOrder-Fallback] 🖱️ Place Order clicked. Attaching AJAX error listener.');

        $(document).one('ajaxError', function (event, jqxhr, settings, thrownError) {
            if (errorCaptured) return;
            errorCaptured = true;

            console.log('[ForceOrder-Fallback] ⚠️ AJAX error caught: ' + settings.url);

            var errorPatterns = [
                "Die gewünschte Zahlungsmethode ist nicht verfügbar.",
                "The requested Payment Method is not available!",
                "PayPal-Gateway hat die Anfrage abgelehnt. Invalid token",
                "PayPal gateway rejected the request. Invalid token",
                "PayPal gateway has rejected request",
                "(#10410: Invalid token)"
            ];

            var detectedError = null;

            try {
                var responseJson = JSON.parse(jqxhr.responseText);
                if (responseJson.message) {
                    for (var i = 0; i < errorPatterns.length; i++) {
                        if (responseJson.message.includes(errorPatterns[i])) {
                            detectedError = errorPatterns[i];
                            break;
                        }
                    }
                }
            } catch (e) {
                for (var i = 0; i < errorPatterns.length; i++) {
                    if (jqxhr.responseText.includes(errorPatterns[i])) {
                        detectedError = errorPatterns[i];
                        break;
                    }
                }
            }

            if (detectedError) {
                console.warn('[ForceOrder-Fallback] 🛑 Detected payment error: ' + detectedError);
                fullScreenLoader.startLoader();

                setTimeout(function () {
                    $.ajax({
                        url: '/forceorder/fallback/trigger',
                        method: 'POST',
                        success: function (response) {
                            console.log('[ForceOrder-Fallback] ✅ Fallback triggered.');
                            if (response.success && response.redirect) {
                              // Invalidate and reload cart so minicart is cleared
                              require(['Magento_Customer/js/customer-data'], function (customerData) {
                                  customerData.invalidate(['cart']);
                                  customerData.reload(['cart'], true);
                              });

                                window.location.href = response.redirect;
                            }
                        },
                        error: function () {
                            console.error('[ForceOrder-Fallback] ❌ Failed to call fallback controller.');
                        }
                    });
                }, 1000);
            } else {
                console.log('[ForceOrder-Fallback] ✅ No matching payment error detected.');
            }
        });
    });
});
