<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Block\ListProduct;

use Magento\Framework\View\Element\Template;
class Module extends Template
{
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind, Template\Context $context, array $data = [])
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $data);
    }
    public function toHtml()
    {
        if ($this->getData('ifconfig')) {
            if (!$this->moduleHelper->getStoreConfig($this->getData('ifconfig'), $this->_storeManager->getStore()->getId())) {
                return "";
            }
        }
        return parent::toHtml();
    }
}