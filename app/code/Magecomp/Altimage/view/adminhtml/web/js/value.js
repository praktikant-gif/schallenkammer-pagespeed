require(['jquery'], function($){ 	
	$("#altimage_product_alt_text_product_altimage_multiselect").on("change", function() {
        var result = "";
	   $('option:selected', $(this)).each(function () {
	   	if(!$("#altimage_product_alt_text_product_altimage_text").val().includes($(this).val()))
	    	result += "{"+$(this).val()+"}";
	  });
        $("#altimage_product_alt_text_product_altimage_text").val($("#altimage_product_alt_text_product_altimage_text").val()+result);
    });
	
    $("#altimage_cms_page_alt_text_cms_page_altimage_multiselect").on("change", function() {
        var result = "";
	   $('option:selected', $(this)).each(function () {
	   	if(!$("#altimage_cms_page_alt_text_cms_page_altimage_text").val().includes($(this).val()))
	    	result += "{"+$(this).val()+"}";
	  });
        $("#altimage_cms_page_alt_text_cms_page_altimage_text").val($("#altimage_cms_page_alt_text_cms_page_altimage_text").val()+result);	   
    });
});