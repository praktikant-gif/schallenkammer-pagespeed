<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Wyomind\ElasticsearchCore\Helper\Url;
/**
 * Class Servers
 */
class Servers extends Field
{
    /**
     * @var \Magento\Framework\UrlInterface
     */
    protected $_urlBuilder = null;
    /**
     * @param Context $context
     * @param array $data
     */
    public function __construct(Context $context, array $data = [])
    {
        parent::__construct($context, $data);
        $this->_urlBuilder = $context->getUrlBuilder();
    }
    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _renderValue(AbstractElement $element)
    {
        if ($element->getTooltip()) {
            $html = '<td class="value with-tooltip">';
            $html .= $this->_getElementHtml($element);
            $html .= '<div class="tooltip"><span class="help"><span></span></span>';
            $html .= '<div class="tooltip-content">' . $element->getTooltip() . '</div></div>';
        } else {
            $html = '<td class="value">';
            $html .= $this->_getElementHtml($element);
        }
        if ($element->getComment()) {
            $html .= '<p class="note"><span>' . $element->getComment() . '</span></p>';
        }
        $html .= '<button ' . 'id="es_test_servers" ' . "callback_url=" . $this->_urlBuilder->getUrl(Url::TEST_CALLBACK_URL) . ' ' . 'onClick="return false;"' . 'style="inline-block" ' . 'class="action-default scalable save primary ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only"' . '><span><span>' . __('Test servers') . '</span></span></button>';
        $html .= '</td>';
        return $html;
    }
}