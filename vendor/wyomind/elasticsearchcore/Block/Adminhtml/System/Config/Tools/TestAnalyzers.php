<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Tools;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Wyomind\ElasticsearchCore\Helper\Config;
/**
 * Class TestAnalyzers
 * @package Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Tools
 */
class TestAnalyzers extends Field
{
    public $scopeConfig;
    /**
     * @var
     */
    private $element;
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
     * @return array
     */
    public function getUserDefinedAnalyzers()
    {
        $settings = $this->getCurrentIndexSettings();
        if (isset($settings['analysis']['analyzer'])) {
            $analyzers = $settings['analysis']['analyzer'];
            $result = [];
            foreach ($analyzers as $name => $data) {
                if (strpos($name, "suffix") === false && strpos($name, "prefix") === false) {
                    $result[$name] = $data;
                }
            }
            return $result;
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
            $userConfig = json_decode($this->scopeConfig->getValue(Config::XML_PATH_CORE_INDEX_SETTINGS, 'stores', 0), true);
            $userAnalysis = json_decode($this->scopeConfig->getValue(Config::XML_PATH_CORE_ANALYSIS_SETTINGS, 'stores', 0), true);
            $userConfig['analysis'] = $userAnalysis;
            $builtinConfig = json_decode($this->scopeConfig->getValue(Config::XML_PATH_CORE_BUILTIN_INDEX_SETTINGS, 'stores', 0), true);
            return array_merge_recursive($userConfig, $builtinConfig);
        } catch (\Exception $e) {
            return [];
        }
    }
    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $this->element = $element;
        return $this->toHtml();
    }
}