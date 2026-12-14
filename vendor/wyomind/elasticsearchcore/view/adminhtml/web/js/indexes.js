/*
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

require(["jquery", "jquery-ui-modules/dialog", "elasticsearchcore_jsonview"], function ($) {
    "use strict";
    $(document).on("click", "a.elc-more-info.active", function () {

        // $('.jsonview').each(function () {
        // let html = $(this).html();
        // if (html.charAt(0) != '<' && html.charAt(1) != '<') {
        //     $(this).JSONView(html);
        // }
        // });
        $(this).toggleClass("active");
        $(this).next().toggleClass("active");
        $(this).next().next().toggleClass("active");
    });

    $(document).on("click", "a.elc-less-info.active", function () {
        $(this).prev().toggleClass("active");
        $(this).toggleClass("active");
        $(this).next().toggleClass("active");
    });

    $(document).on("click", "a.elc-mapping", function () {
        $("#mapping").modal({
            "type": "slide",
            "title": "Mapping data",
            "modalClass": "mage-new-category-dialog form-inline",
            buttons: []
        });

        let json = $(this).attr('mapping-data');
        $("#mapping").JSONView(json);

        $("#mapping").modal("openModal");
    })
});