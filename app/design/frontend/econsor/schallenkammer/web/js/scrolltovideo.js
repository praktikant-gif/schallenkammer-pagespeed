define([
  "jquery"
], 
function($) {
  "use strict";
  $( document ).ready(function() {
    $("[href='#video-view']").click(function (event) {
        event.preventDefault();
        let menuYOffset = $(".sections, .nav-sections").height();
        let viewportYOffset = $($.attr(this, 'href')).offset();

        if ($(window).width() > 768) { //menu is hidden on mobile
          window.scrollTo({top: viewportYOffset.top - menuYOffset, behavior: 'smooth'});
        } else {
           window.scrollTo({top: viewportYOffset.top, behavior: 'smooth'});
        }
    });
  });
});