define([
  "jquery"
], 
function($) {
  "use strict";
    jQuery(window).scroll(function() {
        var height = jQuery(window).scrollTop();
        if (height > 100) {
            jQuery('#back2Top').fadeIn();
        } else {
            jQuery('#back2Top').fadeOut();
        }
    });
    jQuery(document).ready(function() {
        jQuery("#back2Top").click(function(event) {
            event.preventDefault();
            jQuery("html, body").animate({ scrollTop: 0 }, "slow");
            return false;
        });

        //console.log(jQuery('.fooman-surcharge-tax .label').text());
        /*setTimeout(function(){

            var total = jQuery('.grand.totals .price').text();
            var subtotal = parseFloat(jQuery('.totals.sub .amount').text());

            if(jQuery('.fooman-surcharge-tax .label').text() == '' && parseFloat(subtotal) < 30){
                jQuery('.fooman-surcharge-tax .amount').text('5,00 €');
                jQuery('.fooman-surcharge-tax .mark').text('Bearbeitungspauschale');
                jQuery('.fooman-surcharge-tax').show();
                var newTotal = parseFloat(total.replace(/[^\d,-]/g,'').replace(',','.')) + 5.00;
                var grandTotal = newTotal.toFixed(2).toString().replace('.', ',');
                jQuery('.grand.totals .price').text(grandTotal + " €");

            }
        },2000);*/

        ( function( $ ) {
           $( 'a[href="#"]' ).click( function(e) {
              e.preventDefault();
           } );
        } )( jQuery );

    });
});