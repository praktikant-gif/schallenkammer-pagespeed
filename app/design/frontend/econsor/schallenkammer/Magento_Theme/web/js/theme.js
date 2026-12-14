define([
    'jquery',
    'mage/smart-keyboard-handler',
    'mage/mage',
    'domReady!'
], function ($, keyboardHandler) {
    'use strict';

    $('.cart-summary').mage('sticky', {
        container: '#maincontent'
    });

    $('.custom-header-links .custom-header-links-content .custom-link.account-link').clone().appendTo('#store\\.links');
    $('#store\\.links li a').each(function () {
        var id = $(this).attr('id');

        if (id !== undefined) {
            $(this).attr('id', id + '_mobile');
        }
    });

    keyboardHandler.apply();

    console.log('loaded from theme.js file');

    // --- Your Slick thumbnail code ---
    function applyThumbs($wrapper){
        var $slider = $wrapper.find('.slick-slider.slick-initialized');
        if(!$slider.length) return false;

        $slider.each(function(){
            var $thisSlider = $(this);
            if(!$thisSlider.find('.slick-dots li').length) return;

            $thisSlider.find('.slick-slide').each(function(index){
                var thumbUrl = '';

                // 1: Try CSS variable
                var $thumbEl = $(this).find('.element-thumbnail');
                if($thumbEl.length){
                    var cssVar = $thumbEl.css('--bg-url');
                    if(cssVar) {
                        thumbUrl = cssVar.replace(/["']/g, '').replace(/^url\(|\)$/g, '');
                    }
                }

                // 2: Fallback to data-background-images JSON
                if(!thumbUrl){
                    var bgData = $(this).find('[data-background-images]').attr('data-background-images');
                    if(bgData){
                        try {
                            var cleanedData = bgData.replace(/\\/g, '');
                            var bgJson = JSON.parse(cleanedData);
                            if(bgJson.desktop_image){
                                thumbUrl = bgJson.desktop_image;
                            }
                        } catch(e){
                            console.error('Error parsing bgData:', e);
                        }
                    }
                }

                if(thumbUrl){
                    $thisSlider.find('.slick-dots li').eq(index).find('button').css({
                        'background-image': 'url("' + thumbUrl + '")',
                        'background-size': 'cover',
                        'background-position': 'center'
                    });
                }
            });

            // Active state (yeh css se ker le)
            //$thisSlider.find('.slick-dots li.slick-active button').css('border-color', '#DD042D');
        });

        return true;
    }

    $(function(){
        var $wrapper = $('.thumbnail-slider-wrap');
        if($wrapper.length){
            var tries = 0;
            var interval = setInterval(function(){
                if(applyThumbs($wrapper) || tries > 20){
                    clearInterval(interval);
                }
                tries++;
            }, 250);
        }
    });
    // --- End Slick thumbnail code ---

    // Show/hide more links
    $(document).on('click', '.showmorelink', function() {
        $('.more-content-section').addClass('showsec');
        $(this).removeClass('show');
        $('.hidemorelink').addClass('show');
    });
    $(document).on('click', '.hidemorelink', function() {
        $('.more-content-section').removeClass('showsec');
        $(this).removeClass('show');
        $('.showmorelink').addClass('show');
    });
    // Smooth scroll to sections
   $(document).on('click', '.scroll-buttons-wrap a', function(e) {
        e.preventDefault();

        let getTarget = $(this).attr('href');

        if (getTarget.startsWith('#')) {
            getTarget = getTarget.substring(1);
        }

        if ($('.' + getTarget).length) {
            // Adjust this for your header height or extra spacing
            const offsetTop = $('.' + getTarget).offset().top - 60; 

            $('html, body').animate({
                scrollTop: offsetTop
            }, 400); // speed in ms (400 is ~0.4s, much faster than default)
        }
    });


});
