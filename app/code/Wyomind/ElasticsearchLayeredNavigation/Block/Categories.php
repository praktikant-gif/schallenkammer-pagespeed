<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Block;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Category;
class Categories extends Template
{
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind, Context $context, array $data = [])
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $data);
    }
    public function _toHtml()
    {
        if (!$this->_scopeConfig->isSetFlag($this->getData('ifconfig'), "store", $this->_storeManager->getStore()->getCode())) {
            return '';
        } else {
            return parent::_toHtml();
        }
    }
    public function getCurrentCategory()
    {
        return $this->categoryHelper->getCurrentCategory();
    }
    public function getCurrentCategoryParent()
    {
        $category = $this->getCurrentCategory();
        /** @var \Magento\Catalog\Model\Category $parent */
        $parent = $category->getParentCategory();
        try {
            /** @var Store $store */
            $store = $this->storeManager->getStore();
            if ($parent->getId() !== $store->getRootCategoryId()) {
                return $parent;
            }
        } catch (NoSuchEntityException $e) {
            return null;
        }
        return null;
    }
    public function getCurrentCategoryChildren()
    {
        $category = $this->getCurrentCategory();
        return $category->getChildrenCategories();
    }
    public function getCurrentCategorySiblings()
    {
        $category = $this->getCurrentCategory();
        return $category->getParentCategory()->getChildrenCategories();
    }
}