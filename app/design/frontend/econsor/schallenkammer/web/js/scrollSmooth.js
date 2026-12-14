require(['jquery'],

	function($) {
	 
		$('a[href^="#"]').on('click',function(e) {
	       e.preventDefault();
	       if(event.target.id == "scrollToProducts" || event.target.id == "scrollToInformation"){
		       var target = this.hash;      
		       var $target = $(target);
		       
		       $('html, body').stop().animate({
		        'scrollTop': $target.offset().top
		       }, 900, 'swing', function () {
		        window.location.hash = target;
		       });
		   }
	    });
	}
);