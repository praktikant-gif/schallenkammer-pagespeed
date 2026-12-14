<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * Class AnalysisSettings
 * @package Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field
 */
class AnalysisSettings extends Field
{
    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $this->setData('inherit', $element->getData("inherit"));
        $html = "<div>" . parent::_getElementHtml($element) . "</div>";
        $this->setTemplate("Wyomind_ElasticsearchCore::config/analysis-settings.phtml");
        $html .= parent::toHtml();
        return $html;
    }
}
