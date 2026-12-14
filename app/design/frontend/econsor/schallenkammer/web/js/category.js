define([
  "jquery", "domReady!","categoryJs"
],
function($,dom,categoryJs) {
  "use strict";
    jQuery(document).ready(function() {
		jQuery('.ec-toggle-content .read-more').click(function(){
			jQuery(".more-information-content").toggleClass('active');
			jQuery('.read-less').show().css('display','inline-block');
			jQuery('.read-more').hide();
			jQuery('.more-information-content').show();
		});
		jQuery('.ec-toggle-content .read-less').click(function(){
			jQuery(".more-information-content").toggleClass('active');
			jQuery('.read-more').show().css('display','inline-block');
			jQuery('.read-less').hide();
			jQuery('.more-information-content').hide();
		});
	});
});
