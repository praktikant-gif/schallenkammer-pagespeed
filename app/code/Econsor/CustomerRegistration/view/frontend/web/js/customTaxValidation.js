require(['jquery'],
    function($){
        jQuery(document).ready(function() {
            if(jQuery('.form-create-account select#country').val() != 'DE'){
                jQuery('#taxvat').addClass('required-entry');
                jQuery('.field.taxvat').addClass('required');
            }
            jQuery('.form-create-account select#country').change(function(){
                var country = jQuery(this).val();
                if (country != 'DE'){
                    jQuery('#taxvat').addClass('required-entry');
                    jQuery('.field.taxvat').addClass('required');
                }else{
                    jQuery('#taxvat').removeClass('required-entry mage-error');
                    jQuery('.field.taxvat').removeClass('required');
                    jQuery('#taxvat-error').remove();
                }
            });
        });
});
