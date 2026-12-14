<?php

/**
 * Copyright © 2018 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchLayeredNavigation\Helper;

use Magento\Catalog\Model\CategoryRepository;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Registry;
use Wyomind\Framework\Helper\Module;
/**
 * Category Helper
 * Mainly to know the current category on the frontend
 * @package Wyomind\ElasticsearchLayeredNavigation\Helper
 */
class Category extends \Magento\Framework\App\Helper\AbstractHelper
{
	public $framework;
	public $_registry;
	
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind, Context $context)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context);
    }
    public function getCurrentCategory()
    {
        /** @var \Magento\Catalog\Model\Category $category */
        $category = $this->_registry->registry('current_category');
        if ($category) {
            return $category;
        }
        return null;
    }
    /**
     * Get the current category or -1
     * @return int
     */
    public function getCurrentCategoryId()
    {
        /** @var \Magento\Catalog\Model\Category $category */
        $category = $this->_registry->registry('current_category');
        if ($category) {
            return $category->getId();
        }
        return -1;
    }
    public function getCurrentCategoryUrl()
    {
        if ($this->framework->moduleIsEnabled('Wyomind_ShopByBrand')) {
            $brand = $this->_registry->registry('current_brand');
            if ($brand) {
                return '/' . $brand->getData("url_key");
            }
        }
        /** @var \Magento\Catalog\Model\Category $category */
        $category = $this->_registry->registry('current_category');
        if ($category) {
            return $category->getUrl();
        }
        return "/";
    }
    /**
     * @return null
     */
    public function getCurrentCategoryDisplayMode()
    {
        $category = $this->_registry->registry('current_category');
        if ($category) {
            return $category->getDisplayMode();
        }
        return null;
    }
}