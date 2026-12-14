<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Catalog\Model\Category as ModelCategory;
use Magento\Catalog\Model\ResourceModel\Category\Collection;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\ObjectManagerInterface;
/**
 * Class Category
 * @package Wyomind\ElasticsearchCore\Helper
 */
class Category extends AbstractHelper
{
    /**
     * Cache for category collections
     * @var Collection[]
     */
    protected $_categoriesWithPathNames = [];
    public $objectManager = null;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind, Context $context)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context);
    }
    /**
     * Return given category path name using specified separator
     *
     * @param ModelCategory $category
     * @param string $separator
     * @return string
     */
    public function getCategoryPathName(ModelCategory $category, $separator = ' > ')
    {
        $categoryId = $category->getId();
        $storeId = $category->getStoreId();
        $categoryWithPathNames = $this->getCategoriesWithPathNames($storeId)->getItemById($categoryId);
        if ($categoryWithPathNames) {
            $pathNames = $categoryWithPathNames->getData('path_names');
            if ($pathNames instanceof \ArrayObject) {
                $pathNames = $pathNames->getArrayCopy();
            }
            return implode($separator, $pathNames);
        }
        return $category->getName();
    }
    /**
     * Retrieve all categories of given store with path names
     *
     * @param mixed $storeId
     * @return Collection
     */
    public function getCategoriesWithPathNames($storeId)
    {
        if (!isset($this->_categoriesWithPathNames[$storeId])) {
            $collection = $this->createCategoryCollection()->addAttributeToSelect('name')->setStoreId($storeId);
            foreach ($collection as $category) {
                /** @var ModelCategory $category */
                $category->setData('path_names', []);
                $pathIds = array_slice($category->getPathIds(), 2);
                if (!empty($pathIds)) {
                    foreach ($pathIds as $pathId) {
                        /** @var ModelCategory $item */
                        $item = $collection->getItemById($pathId);
                        if ($item) {
                            $pathNames = $category->getData('path_names');
                            $pathNames[] = $item->getName();
                            $category->setData('path_names', $pathNames);
                        }
                    }
                }
            }
            $this->_categoriesWithPathNames[$storeId] = $collection;
        }
        return $this->_categoriesWithPathNames[$storeId];
    }
    /**
     * @return Collection
     */
    public function createCategoryCollection()
    {
        return $this->objectManager->create(Collection::class);
    }
}