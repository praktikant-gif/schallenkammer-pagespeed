define([
    'jquery',
    'mage/template',
    'mage/translate',
    'priceUtils',
    'Econsor_UpdateChildAttributes/js/attribute-update'
], function ($, mageTemplate, $t, priceUtils) {
    return function (widget) {
        $.widget('mage.SwatchRenderer', widget, {
            options: {
                attributeUpdateSelector: '.child-update-frame',
            },
            attributeUpdate: {},
            freshLoad: true,
            getProductId: function(){
                let $widget = this,
                    options = _.object(_.keys($widget.optionsMap), {});
                $widget.element.find('.' + $widget.options.classes.attributeClass + '[data-option-selected]').each(function () {
                    let attributeId = $(this).attr('data-attribute-id');

                    options[attributeId] = $(this).attr('data-option-selected');
                });
                return _.findKey($widget.options.jsonConfig.index, options);
            },

            _create: function () {
                this.attributeUpdate = $(this.options.attributeUpdateSelector);
                this._super();
                $('.select-variation').bind('click', {widget: this},this._configureClickedProduct);
                $('.catalog-product-view .action.primary.tocart').bind('click', {widget: this},this._addRequiredClass);
                $('.action.secondary.configurationReset').bind('click', {widget: this},this._resetSelection);


            },

            _resetSelection: function(event) {
                let swatchOptions = $('.swatch-option.selected');

                $widget = event.data.widget;
                swatchOptions.each(function(){
                    var $parent = $(this).parents('.' + $widget.options.classes.attributeClass),
                        $label = $parent.find('.' + $widget.options.classes.attributeSelectedOptionLabelClass),
                        $input = $parent.find('.' + $widget.options.classes.attributeInput);

                   $parent.removeAttr('data-option-selected').find('.selected').removeClass('selected');
                    $input.val('');
                    $label.text('');
                    $(this).attr('aria-checked', false);


                })
                var configureProductLabel = $t('Bitte konfigurieren Sie Ihr Produkt');
                $('.action.towishlist').hide();
                $('.catalog-product-view .action.primary.tocart').hide();
                $('.action.secondary.configurationReset').html(configureProductLabel);
                $widget._Rebuild();
                $widget._UpdatePrice();
            },

            _UpdatePrice: function () {
                var $widget = this,
                    $product = $widget.element.parents($widget.options.selectorProduct),
                    $productPrice = $product.find(this.options.selectorProductPrice),
                    result = $widget._getNewPrices(),
                    tierPriceHtml,
                    isShow;

                try
                {
                    $productPrice.trigger(
                        'updatePrice',
                        {
                            'prices': $widget._getPrices(result, $productPrice.priceBox('option').prices)
                        }
                    );
                }
                catch(e)
                {

                }

                isShow = typeof result != 'undefined' && result.oldPrice.amount !== result.finalPrice.amount;

                $productPrice.find('span:first').toggleClass('special-price', isShow);

                $product.find(this.options.slyOldPriceSelector)[isShow ? 'show' : 'hide']();

                if (typeof result != 'undefined' && result.tierPrices && result.tierPrices.length) {

                    if (this.options.tierPriceTemplate) {
                        tierPriceHtml = mageTemplate(
                            this.options.tierPriceTemplate,
                            {
                                'tierPrices': result.tierPrices,
                                '$t': $t,
                                'currencyFormat': this.options.jsonConfig.currencyFormat,
                                'priceUtils': priceUtils
                            }
                        );
                        $(this.options.tierPriceBlockSelector).html(tierPriceHtml).show();
                    }
                } else {
                    $(this.options.tierPriceBlockSelector).hide();
                }

                $(this.options.normalPriceLabelSelector).hide();

                _.each($('.' + this.options.classes.attributeOptionsWrapper), function (attribute) {
                    if ($(attribute).find('.' + this.options.classes.optionClass + '.selected').length === 0) {
                        if ($(attribute).find('.' + this.options.classes.selectClass).length > 0) {
                            _.each($(attribute).find('.' + this.options.classes.selectClass), function (dropdown) {
                                if ($(dropdown).val() === '0') {
                                    $(this.options.normalPriceLabelSelector).show();
                                }
                            }.bind(this));
                        } else {
                            $(this.options.normalPriceLabelSelector).show();
                        }
                    }
                }.bind(this));

                var configureProductLabel = $t('Bitte konfigurieren Sie Ihr Produkt');
                var configureProductLabelReset = $t('Konfiguration zurücksetzen');
                if($('.swatch-opt').find('div[aria-checked="true"]').length > 0){
                    $('.action.secondary.configurationReset').html(configureProductLabelReset);
                } else {
                    $('.action.towishlist').hide();
                    $('.action.secondary.configurationReset').html(configureProductLabel);
                }
            },

            _RenderSwatchOptions: function (config, controlId) {

                if(config.code!='color')
                {


                config.options = config.options.sort(function(a,b) {

                    if (Number(a.label) && Number(b.label)) {
                        return (+a.label > +b.label) ? 1 : -1
                    } else {
                        return (a.label > b.label) ? 1 : -1;
                    }
                });
                }
                var optionConfig = this.options.jsonSwatchConfig[config.id],
                    optionClass = this.options.classes.optionClass,
                    sizeConfig = this.options.jsonSwatchImageSizeConfig,
                    moreLimit = parseInt(this.options.numberToShow, 10),
                    moreClass = this.options.classes.moreButton,
                    moreText = this.options.moreButtonText,
                    countAttributes = 0,
                    html = '';

                if (!this.options.jsonSwatchConfig.hasOwnProperty(config.id)) {
                    return '';
                }

                $.each(config.options, function (index) {
                    var id,
                        type,
                        value,
                        thumb,
                        label,
                        width,
                        height,
                        attr,
                        swatchImageWidth,
                        swatchImageHeight;

                    if (!optionConfig.hasOwnProperty(this.id)) {
                        return '';
                    }

                    // Add more button
                    if (moreLimit === countAttributes++) {
                        html += '<a href="#" class="' + moreClass + '"><span>' + moreText + '</span></a>';
                    }

                    id = this.id;
                    type = parseInt(optionConfig[id].type, 10);
                    value = optionConfig[id].hasOwnProperty('value') ?
                        $('<i></i>').text(optionConfig[id].value).html() : '';
                    thumb = optionConfig[id].hasOwnProperty('thumb') ? optionConfig[id].thumb : '';
                    width = _.has(sizeConfig, 'swatchThumb') ? sizeConfig.swatchThumb.width : 110;
                    height = _.has(sizeConfig, 'swatchThumb') ? sizeConfig.swatchThumb.height : 90;
                    label = this.label ? $('<i></i>').text(this.label).html() : '';
                    if(Number(label))
                    {
                        label = Number(label).toLocaleString('de-DE');
                    }
                    if(Number(value))
                    {
                        value = Number(value).toLocaleString('de-DE');
                    }
                    attr =
                        ' id="' + controlId + '-item-' + id + '"' +
                        ' index="' + index + '"' +
                        ' aria-checked="false"' +
                        ' aria-describedby="' + controlId + '"' +
                        ' tabindex="0"' +
                        ' data-option-type="' + type + '"' +
                        ' data-option-id="' + id + '"' +
                        ' data-option-label="' + label + '"' +
                        ' aria-label="' + label + '"' +
                        ' role="option"' +
                        ' data-thumb-width="' + width + '"' +
                        ' data-thumb-height="' + height + '"';

                    attr += thumb !== '' ? ' data-option-tooltip-thumb="' + thumb + '"' : '';
                    attr += value !== '' ? ' data-option-tooltip-value="' + value + '"' : '';

                    swatchImageWidth = _.has(sizeConfig, 'swatchImage') ? sizeConfig.swatchImage.width : 30;
                    swatchImageHeight = _.has(sizeConfig, 'swatchImage') ? sizeConfig.swatchImage.height : 20;

                    if (!this.hasOwnProperty('products') || this.products.length <= 0) {
                        attr += ' data-option-empty="true"';
                    }

                    if (type === 0) {

                        // Text
                        html += '<div class="' + optionClass + ' text" ' + attr + '>' + (value ? value : label) +
                            '</div>';
                    } else if (type === 1) {
                        // Color
                        html += '<div class="' + optionClass + ' color test test" ' + attr +
                            ' style="background: ' + value +
                            ' no-repeat center; background-size: initial;">' + '' +
                            '</div>';
                    } else if (type === 2) {
                        // Image
                        html += '<div class="' + optionClass + ' image" ' + attr +
                            ' style="background: url(' + value + ') no-repeat center; background-size: initial;width:' +
                            swatchImageWidth + 'px; height:' + swatchImageHeight + 'px">' + '' +
                            '</div>';
                    } else if (type === 3) {
                        // Clear
                        html += '<div class="' + optionClass + '" ' + attr + '></div>';
                    } else {
                        // Default
                        html += '<div class="' + optionClass + '" ' + attr + '>' + label + '</div>';
                    }
                    });

                return html;
                },

            _init: function () {
                var configureProductLabel = $t('Bitte konfigurieren Sie Ihr Produkt');
                this._super();
                let queryString = window.location.search;
                let urlParams = new URLSearchParams(queryString);
                if(urlParams.has('auswahl'))
                {
                    let desiredSku = urlParams.get('auswahl').toUpperCase();
                    if ($('#sku-'+desiredSku).length>0) 
                    {
                        $('#sku-'+(desiredSku)).find('a').click();
                    }
                } else {
                    $('.action.secondary.configurationReset').html(configureProductLabel);
                }


            },

            _OnClick: function ($this, $widget) {
                this._super($this, $widget);
                this._updateProductId($this);
                this._UpdatePrice();

                this._loadMedia();

            },

            _OnChange: function ($this, $widget) {

                this._super($this, $widget);
                this._updateProductId($this);
                this._UpdatePrice();


            },

            _RenderControls: function () {
                var $widget = this,
                    container = this.element,
                    classes = this.options.classes,
                    chooseText = this.options.jsonConfig.chooseText,
                    showTooltip = this.options.showTooltip;

                $widget.optionsMap = {};

                $.each(this.options.jsonConfig.attributes, function () {
                    var item = this,
                        controlLabelId = 'option-label-' + item.code + '-' + item.id,
                        options = $widget._RenderSwatchOptions(item, controlLabelId),
                        select = $widget._RenderSwatchSelect(item, chooseText),
                        input = $widget._RenderFormInput(item),
                        listLabel = '',
                        label = '';

                    // Show only swatch controls
                    if ($widget.options.onlySwatches && !$widget.options.jsonSwatchConfig.hasOwnProperty(item.id)) {
                        return;
                    }

                    if ($widget.options.enableControlLabel) {
                        label +=
                            '<span id="' + controlLabelId + '" class="' + classes.attributeLabelClass + '">' +
                            $('<i></i>').text(item.label).html() +
                            '</span>' +
                            '<span class="' + classes.attributeSelectedOptionLabelClass + '"></span>';
                    }

                    if ($widget.inProductList) {
                        $widget.productForm.append(input);
                        input = '';
                        listLabel = 'aria-label="' + $('<i></i>').text(item.label).html() + '"';
                    } else {
                        listLabel = 'aria-labelledby="' + controlLabelId + '"';
                    }

                    // Create new control
                    container.append(
                        '<div class="' + classes.attributeClass + ' ' + item.code + '" ' +
                        'data-attribute-code="' + item.code + '" ' +
                        'data-attribute-id="' + item.id + '">' +
                        label +
                        '<div aria-activedescendant="" ' +
                        'tabindex="0" ' +
                        'aria-invalid="false" ' +
                        'aria-required="true" ' +
                        'role="listbox" ' + listLabel +
                        'class="' + classes.attributeOptionsWrapper + ' clearfix">' +
                        options + select +
                        '</div>' + input +
                        '</div>'
                    );

                    $widget.optionsMap[item.id] = {};

                    // Aggregate options array to hash (key => value)
                    $.each(item.options, function () {
                        if (this.products.length > 0 && typeof $widget.options.jsonConfig.optionPrices[this.products[0]] !=='undefined') {
                            $widget.optionsMap[item.id][this.id] = {
                                price: parseInt(
                                    $widget.options.jsonConfig.optionPrices[this.products[0]].finalPrice.amount,
                                    10
                                ),
                                products: this.products
                            };
                        }

                    });
                });

                if (showTooltip === 1) {
                    // Connect Tooltip
                    container
                        .find('[data-option-type="1"], [data-option-type="2"],' +
                            ' [data-option-type="0"], [data-option-type="3"]')
                        .SwatchRendererTooltip();
                }

                // Hide all elements below more button
                $('.' + classes.moreButton).nextAll().hide();

                // Handle events like click or change
                $widget._EventListener();

                // Rewind options
                $widget._Rewind(container);

                //Emulate click on all swatches from Request
                $widget._EmulateSelected($.parseQuery());
                $widget._EmulateSelected($widget._getSelectedAttributes());
            },

            _EmulateSelectedByAttributeId: function (selectedAttributes) {

                this.element.find('.swatch-option.selected').trigger('click');
                $.each(selectedAttributes, $.proxy(function (attributeId, optionId) {


                    var elem = this.element.find('.' + this.options.classes.attributeClass +
                        '[data-attribute-id="' + attributeId + '"] [data-option-id="' + optionId + '"]'),
                        parentInput = elem.parent();
                    if (elem.hasClass('selected')) {
                        return;
                    }

                    if (parentInput.hasClass(this.options.classes.selectClass)) {
                        parentInput.val(optionId);
                        parentInput.trigger('change');

                    } else {
                        elem.click();


                    }
                }, this));


            },

            _addRequiredClass: function(event) {

                $('.swatch-attribute-options').removeClass('required');
                let notSelected = $('.swatch-attribute-options').not($('.swatch-attribute-options').find('.selected').parent());
                let notSelectedNotDropdown = notSelected.not(notSelected.find('select').parent())
                notSelectedNotDropdown.addClass('required');
                let notSelectedSelect = $('.swatch-attribute-options').find('select').parent();
                notSelectedSelect.each(function()
                {

                    if($(this).find('select').val()==0)
                    {
                        $(this).addClass('required');
                    }
                })
            },
            _configureClickedProduct: function(event)
            {
                let sku = $(this).parent().parent().find('.sku').text().replace('Artikelnummer: ', '');
                let attributes = $(this).parent().parent().find('.product-details span');
                let jsonConfig = event.data.widget.options.jsonConfig;
                let productId = jsonConfig.productId
                let config = jsonConfig.index[productId];




                attributeValueArray = {};
                attributes.each(function()
                {

                    if(this.className!='' && this.className!="sku")
                    {
                        let attr = jsonConfig.attributes.find(element => element.code==this.className);
                        let attrId = attr.id;
                        let attrValue = $(this).text().split(': ').pop();
                        let correctAttrOpt = attr.options.find(element => element.label == attrValue);

                        attributeValueArray[attrId]=correctAttrOpt.id;
                    }

                })

                event.data.widget._EmulateSelectedByAttributeId(attributeValueArray);
                event.data.widget._EmulateSelectedByAttributeId(attributeValueArray);

                event.data.widget._UpdatePrice();

                let queryString = window.location.search;
                let urlParams = new URLSearchParams(queryString);
                let selectedSku = urlParams.get('auswahl').toUpperCase();
                if(urlParams.has('auswahl') && $('#sku-'+selectedSku).length>0 && event.data.widget.freshLoad)
                {
                    let elementTop = $('#sku-'+selectedSku)[0].getBoundingClientRect().top-$('.sections.nav-sections')[0].getBoundingClientRect().height
                    $(window).scrollTop(elementTop);
                    console.log('scroll '+elementTop);
                    event.data.widget.freshLoad = false;
                }
                else
                {
                    $(window).scrollTop(0);
                }
            },

            _updateProductId: function() {
                let productId = this.getProductId(),
                    widget = this.attributeUpdate.data('updatechildattributesAttributeUpdate');



                    if (widget !== undefined) {


                    if (productId) {
                        widget.observables.productId(productId);
                        $('.action.towishlist').show();
                        $('.catalog-product-view .action.primary.tocart').show();
                        $('.action.warn-invalid-conf').hide();

                        } else {
                            widget.observables.productId(-1);
                        $('.action.towishlist').hide();
                        $('.catalog-product-view .action.primary.tocart').hide();
                        $('.action.warn-invalid-conf').show();

                        }
                    }

            }
        });
        return $.mage.SwatchRenderer;
    };
});
