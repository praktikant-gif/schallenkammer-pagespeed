define([
  "jquery", "domReady!","categoryModal","Magento_Ui/js/modal/modal"
],
function($,dom,categoryModal,modal) {


  	var options = {
        type: 'popup',
        responsive: true,
        innerScroll: true,
        buttons: [],
        opened: function($Event){
          $(".modal-footer").hide();
        }
    };
    var popup = modal(options, $('#contact-popup-modal'));
       	$("#individual-Request , .action.primary.indireq" ).on('click',function(){
            $("#contact-popup-modal").modal(options).modal("openModal");
        });
});
