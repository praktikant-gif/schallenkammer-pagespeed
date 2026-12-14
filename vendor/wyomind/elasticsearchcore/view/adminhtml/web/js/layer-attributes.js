/*
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

define([
    'jquery',
    'uiRegistry'
], function (
    $,
    registry
) {
    return {

        globalObserversAlreadySet: false,
        /**
         * Something like the constructor
         * @param config
         * @param component
         * @constructor
         */
        'Wyomind_ElasticsearchCore/js/layer-attributes': function (config, component) {
            let eltId = config.eltId;
            window['update' + eltId + 'Json'] = function () {

                let tbody = $('#' + eltId + '_table tbody');
                let position = 1;
                let trs = tbody.find('tr');
                trs.each(function (tr) {
                    $(trs[tr]).find('#position').val(position++);
                });

                let data = [];
                $('#' + eltId + '_table tbody tr:not(.add):not(.template)').each(function (i, tr) {
                    data.push({
                        position: $(tr).find('#position').val(),
                        attribute_code: $(tr).find('.attribute').val(),
                        closed: ($(tr).find('#closed').length === 1) ? ($(tr).find('#closed').prop('checked') ? 1 : 0) : 0,
                        show_results_count: $(tr).find('#show_results_count').prop('checked') ? 1 : 0,
                        show_more_less: $(tr).find('#show_more_less').prop('checked') ? 1 : 0,
                        show_more_less_nb_values: $(tr).find('#show_more_less_nb_values').val(),
                        show_layer_filter: $(tr).find('#show_layer_filter').prop('checked') ? 1 : 0,
                        generate_url: $(tr).find('#generate_url').prop('checked') ? 1 : 0,
                        no_follow: $(tr).find('#no_follow').prop('checked') ? 1 : 0
                    })
                });

                $('#' + eltId + ', input[name=' + eltId + ']')
                    .val(JSON.stringify(data))
                    .trigger('change');
            };

            $(document).on('change', 'input#' + eltId + '_inherit', function () {
                //debugger;
                let checked = $(this).prop('checked');
                if (checked) {
                    $('input#' + eltId).attr('disabled', true);
                } else {
                    $('input#' + eltId).attr('disabled', false);
                }
            });

            let tableBody = $('#' + eltId + '_table tbody');
            // set the table sortable
            tableBody.sortable({
                items: "tr.sortable",
                handle: "span.handle",
                stop: function (evt, ui) {
                    window['update' + eltId + 'Json']();
                }
            });

            // add a new filter
            $('#' + eltId + '_table tbody span.add').on('click', function () {
                if ($('div[data-index=elsln]').length && $('div[data-index=elsln]').hasClass('disabled')) {
                    return false;
                }
                $('#' + eltId + '_table tbody tr.template')
                    .clone()
                    .removeClass('template')
                    .removeClass('hidden')
                    .insertBefore($('#' + eltId + '_table tbody tr.add'));
                window['update' + eltId + 'Json']();
            });
            tableBody.on('click', 'span.delete', function (evt) {
                if ($('div[data-index=elsln]').length && $('div[data-index=elsln]').hasClass('disabled')) {
                    return false;
                }
                let tr = $($(evt.target).parents('tr')[0]);
                tr.remove();
                window['update' + eltId + 'Json']();
            });

            // updating show more/less
            tableBody.on('click', function (evt) {
                if ($('div[data-index=elsln]').length && $('div[data-index=elsln]').hasClass('disabled')) {
                    return false;
                }
                let elt = $(evt.target);
                if (elt.attr('id') === 'show_more_less') {
                    if (elt.prop('checked')) {
                        $($(elt.parents('tr')[0]).find('#show_more_less_nb_values').parents('td')[0]).removeClass('hide');
                    } else {
                        $($(elt.parents('tr')[0]).find('#show_more_less_nb_values').parents('td')[0]).addClass('hide');
                    }
                }
                window['update' + eltId + 'Json']();
            });


            // updating option depending on the selected attribute.
            tableBody.on('change', '.attribute', function (evt) {
                if ($('div[data-index=elsln]').length && $('div[data-index=elsln]').hasClass('disabled')) {
                    return false;
                }
                let elt = $(evt.target);
                let attribute = elt.val();
                let attrType = $(elt.find('option:selected')).attr('type');
                if (attribute === "final_price" || attribute === "rating" || attribute === "categories" || attrType === "boolean") {
                    $($(elt.parents('tr')[0]).find('#show_more_less').parents('td')[0]).addClass('hide');
                    $($(elt.parents('tr')[0]).find('#show_more_less_nb_values').parents('td')[0]).addClass('hide');
                    $($(elt.parents('tr')[0]).find('#show_layer_filter').parents('td')[0]).addClass('hide');
                    if (attrType === "boolean") {
                        $($(elt.parents('tr')[0]).find('#generate_url').parents('td')[0]).addClass('hide');
                        $($(elt.parents('tr')[0]).find('#no_follow').parents('td')[0]).addClass('hide');
                    }
                    if (attribute === "final_price") {
                        $($(elt.parents('tr')[0]).find('#show_results_count').parents('td')[0]).addClass('hide');
                    } else {
                        $($(elt.parents('tr')[0]).find('#show_results_count').parents('td')[0]).removeClass('hide');
                    }
                } else {
                    $($(elt.parents('tr')[0]).find('#show_more_less').parents('td')[0]).removeClass('hide');
                    if ($(elt.parents('tr')[0]).find('#show_more_less').prop('checked')) {
                        $($(elt.parents('tr')[0]).find('#show_more_less_nb_values').parents('td')[0]).removeClass('hide')
                    }
                    $($(elt.parents('tr')[0]).find('#show_layer_filter').parents('td')[0]).removeClass('hide');
                    $($(elt.parents('tr')[0]).find('#generate_url').parents('td')[0]).removeClass('hide');
                    $($(elt.parents('tr')[0]).find('#no_follow').parents('td')[0]).removeClass('hide');
                    $($(elt.parents('tr')[0]).find('#show_results_count').parents('td')[0]).removeClass('hide')
                }
                window['update' + eltId + 'Json']();
            });


            // CATEGORIES PAGE SPECIFIC
            $(document).on('change', 'input[type=checkbox][name=' + eltId + '_use_store_config]', function (evt) {
                let jsonFieldId = $(evt.target).attr('name').replace('_use_store_config', '');
                let enableFieldId = $(evt.target).attr('name').replace('_use_store_config', '_enable');
                let id = jsonFieldId + '_table';
                if ($(evt.target).val() === "0") {
                    let enableField = $('input[name=' + enableFieldId + ']');
                    if (enableField.length === 0 || enableField.val() !== "0") {
                        $('#' + id).removeClass('hidden');
                    } else {
                        $('#' + id).addClass('hidden');
                    }
                    $('div[data-index=' + enableFieldId + ']').css({'display': 'block'});
                    if ($('input[name=' + eltId + ']').val() === '') {
                        window['update' + eltId + 'Json']();
                    }
                } else {
                    $('#' + id).addClass('hidden');
                    $('div[data-index=' + enableFieldId + ']').css({'display': 'none'});
                }
            });
            $(document).on('change', 'input[type=checkbox][name=' + eltId + '_enable]', function (evt) {
                let jsonFieldId = $(evt.target).attr('name').replace('_enable', '');
                let id = jsonFieldId + '_table';
                if ($(evt.target).val() === "0") {
                    $('#' + id).addClass('hidden');
                } else {
                    $('#' + id).removeClass('hidden');
                }
            });
            $('input[type=checkbox][name=' + eltId + '_use_store_config]').trigger('change');
            if ($('div[data-index=elsln]').hasClass('disabled')) {
                $('div[data-index=elsln] input').addClass('disabled').attr('disabled', true);
                $('div[data-index=elsln] select').addClass('disabled').attr('disabled', true);
            }

        }
    };
});
