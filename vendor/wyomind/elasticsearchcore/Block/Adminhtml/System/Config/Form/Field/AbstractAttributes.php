<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Wyomind\ElasticsearchCore\Helper\Config;
abstract class AbstractAttributes extends Field
{
    /**
     * @var array
     */
    protected $requiredAttributes = [];
    /**
     * @var string
     */
    protected $elementId = "";
    /**
     * @var null
     */
    protected $element = null;
    /**
     * @var string
     */
    protected $typeId = "";
    /**
     * @var array
     */
    protected $_data = [];
    /**
     * @var array
     */
    protected $ignoredAttributes = [];
    public $scopeConfig;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        /** @delegation off */
        Context $context,
        array $data = []
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $data);
    }
    /**
     * @return mixed
     */
    public abstract function getAttributes();
    /**
     * @return string
     */
    public function getElementId()
    {
        return $this->elementId;
    }
    /**
     * @return string
     */
    public function getTypeId()
    {
        return $this->typeId;
    }
    /**
     * @return array
     */
    public function getConfigData()
    {
        return $this->_data;
    }
    /**
     * @return array
     */
    public function getRequiredAttributes()
    {
        return $this->requiredAttributes;
    }
    /**
     * @return array
     */
    public function getUserDefinedAnalyzers()
    {
        $settings = $this->getCurrentIndexSettings();
        if (isset($settings['analysis']['analyzer'])) {
            $analyzers = array_keys($settings['analysis']['analyzer']);
            $analyzers = array_filter($analyzers, function ($analyzer) {
                return strpos($analyzer, "suffix") === false && strpos($analyzer, "prefix") === false;
            });
            return $analyzers;
        } else {
            return [];
        }
    }
    /**
     * @return array
     */
    public function getCurrentIndexSettings()
    {
        try {
            $userConfig = json_decode($this->scopeConfig->getValue(Config::XML_PATH_CORE_INDEX_SETTINGS, $this->element->getScope(), $this->element->getScope() == "default" ? 0 : $this->_storeManager->getStore()->getId()), true);
            $analysisConfig = json_decode($this->scopeConfig->getValue(Config::XML_PATH_CORE_ANALYSIS_SETTINGS, $this->element->getScope(), $this->element->getScope() == "default" ? 0 : $this->_storeManager->getStore()->getId()), true);
            $userConfig['analysis'] = $analysisConfig;
            $builtinConfig = json_decode($this->scopeConfig->getValue(Config::XML_PATH_CORE_BUILTIN_INDEX_SETTINGS, $this->element->getScope(), $this->element->getScope() == "default" ? 0 : $this->_storeManager->getStore()->getId()), true);
            return array_merge_recursive($userConfig, $builtinConfig);
        } catch (\Exception $e) {
            return [];
        }
    }
    /**
     * @param $selected
     * @param bool $search
     * @param string $attributeCode
     * @param string $class
     * @return string
     */
    public function getBoostSelect($selected, $search = false, $attributeCode = "", $class = "")
    {
        return "<select id='boost_" . $attributeCode . "' 
                class='product-attributes " . ($search ? '' : ' disabled ') . " " . $class . "'
                 attribute-code='" . $attributeCode . "' style='width:50px'>
                <option value = '10' " . ($selected == 10 ? "selected='selected'" : "") . ">10</option >
                <option value = '9' " . ($selected == 9 ? "selected='selected'" : "") . ">9</option >
                <option value = '8' " . ($selected == 8 ? "selected='selected'" : "") . ">8</option >
                <option value = '7' " . ($selected == 7 ? "selected='selected'" : "") . ">7</option >
                <option value = '6' " . ($selected == 6 ? "selected='selected'" : "") . ">6</option >
                <option value = '5' " . ($selected == 5 ? "selected='selected'" : "") . ">5</option >
                <option value = '4' " . ($selected == 4 ? "selected='selected'" : "") . ">4</option >
                <option value = '3' " . ($selected == 3 ? "selected='selected'" : "") . ">3</option >
                <option value = '2' " . ($selected == 2 ? "selected='selected'" : "") . ">2</option >
                <option value = '1' " . ($selected == 1 ? "selected='selected'" : "") . ">1</option >
                </select > ";
    }
    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $value = $element->getData('value');
        $this->element = $element;
        try {
            $this->_data = json_decode($value, true);
            if ($this->_data === null) {
                $this->_data = [];
            }
        } catch (\Exception $e) {
            $this->_data = [];
        }
        $element->setData('value', json_encode($this->_data));
        $html = $element->getElementHtml();
        $eltId = $element->getId();
        $this->elementId = $eltId;
        $html .= $this->toHtml();
        return $html;
    }
    /**
     * @return string
     */
    public function toHtml()
    {
        $this->setTemplate("Wyomind_ElasticsearchCore::config/product-attributes.phtml");
        return parent::toHtml();
    }
}