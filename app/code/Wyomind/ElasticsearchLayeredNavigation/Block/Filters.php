<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Category;
class Filters extends Template
{
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind, Context $context, array $data = [])
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $data);
    }
    public function _toHtml()
    {
        $currentCategory = $this->categoryHelper->getCurrentCategory();
        if ($currentCategory) {
            if ($currentCategory->getData($this->getData('uid') . '_layer_use_store_config') === "0") {
                if ($currentCategory->getData($this->getData('uid') . '_layer_enable') === "0") {
                    return '';
                } else {
                    return parent::_toHtml();
                }
            } else {
                if (!$this->_scopeConfig->isSetFlag($this->getData('ifconfig'), "store", $this->_storeManager->getStore()->getCode())) {
                    return '';
                } else {
                    return parent::_toHtml();
                }
            }
        } else {
            if (!$this->_scopeConfig->isSetFlag($this->getData('ifconfig'), "store", $this->_storeManager->getStore()->getCode())) {
                return '';
            } else {
                return parent::_toHtml();
            }
        }
        return '';
    }
}