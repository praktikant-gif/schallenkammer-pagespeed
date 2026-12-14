<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Plugin\Catalog\Model\Product;

use Closure;
use Magento\Catalog\Model\Indexer\Product\Price\Action\Rows;
use Magento\Catalog\Model\Product\Action\Interceptor;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
/**
 * Class Action
 * @package Wyomind\ElasticsearchCore\Plugin\Catalog\Model\Product
 */
class Action
{
    public $_eventManager = null;
    public $_productPriceIndexerRows;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
    }
    /**
     * @param Interceptor $interceptor
     * @param Closure $closure
     * @param $productIds
     * @param $attrData
     * @param $storeId
     * @return Interceptor
     * @throws InputException
     * @throws LocalizedException
     */
    public function aroundUpdateAttributes(Interceptor $interceptor, Closure $closure, $productIds, $attrData, $storeId)
    {
        $result = $closure($productIds, $attrData, $storeId);
        $this->_productPriceIndexerRows->execute($productIds);
        $this->_eventManager->dispatch("catalog_product_attribute_update_after", ['id' => $productIds]);
        return $result;
    }
}