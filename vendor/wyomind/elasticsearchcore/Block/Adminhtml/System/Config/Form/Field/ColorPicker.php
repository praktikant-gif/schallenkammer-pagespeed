<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
class ColorPicker extends Field
{
    /**
     * ColorPicker constructor.
     * @param Context $context
     * @param array $data
     */
    public function __construct(Context $context, array $data = [])
    {
        parent::__construct($context, $data);
    }
    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $html = $element->getElementHtml();
        $value = $element->getData('value');
        $html .= '<script type="text/javascript">
            require(["jquery","jquery/colorpicker/js/colorpicker"], function ($) {
                $(document).ready(function () {
                    var $elementId = $("#' . $element->getHtmlId() . '");
                    $elementId.css("backgroundColor", "' . $value . '");
                    $elementId.ColorPicker({
                        color: "' . $value . '",
                        onChange: function (hsb, hex, rgb) {
                            $elementId.css("backgroundColor", "#" + hex).val("#" + hex);
                            $elementId.trigger("color-changed");
                        }
                    }).bind("keyup", function(){
                        $(this).ColorPickerSetColor(this.value);
                        if (this.value.startsWith("#")) {
                            $elementId.css("backgroundColor", this.value).val(this.value);
                        } else {
                            $elementId.css("backgroundColor", "#" + this.value).val("#" + this.value);
                        }
                        $elementId.trigger("color-changed");
                    });
                });
            });
            </script>';
        return $html;
    }
}