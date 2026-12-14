<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Tax\Model\ClassModel;
use Magento\Tax\Model\Config;
use Magento\Tax\Model\ResourceModel\TaxClass\CollectionFactory;
use Magento\Tax\Model\TaxCalculation;
/**
 * Tax helper
 */
class Tax extends AbstractHelper
{
    /**
     * @var CollectionFactory
     */
    protected $taxClassCollectionFactory;
    public $taxCalculation;
    public $taxConfig;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind, Context $context, CollectionFactory $taxClassCollectionFactory)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $this->taxClassCollectionFactory = $taxClassCollectionFactory;
        parent::__construct($context);
    }
    /**
     * Get tax rates
     * @param mixed $store
     * @return array
     */
    public function getRates($store = null)
    {
        $rates = [];
        foreach ($this->getProductTaxClasses() as $taxClass) {
            /** @var TaxClass $taxClass */
            $rates[$taxClass->getId()] = $this->taxCalculation->getCalculatedRate($taxClass->getId(), null, $store);
        }
        return $rates;
    }
    /**
     * Get all product tax classes
     * /**
     * @return \Magento\Tax\Model\ResourceModel\TaxClass\Collection
     */
    protected function getProductTaxClasses()
    {
        return $this->taxClassCollectionFactory->create()->setClassTypeFilter(ClassModel::TAX_CLASS_TYPE_PRODUCT);
    }
    /**
     * Should we convert prices
     * @param mixed $store
     * @return bool
     */
    public function needPriceConversion($store = null)
    {
        $priceIncludesTax = $this->priceIncludesTax($store);
        $priceDisplayType = $this->taxConfig->getPriceDisplayType($store);
        if ($priceIncludesTax) {
            return $priceDisplayType == Config::DISPLAY_TYPE_EXCLUDING_TAX;
        }
        return $priceDisplayType == Config::DISPLAY_TYPE_INCLUDING_TAX || $priceDisplayType == Config::DISPLAY_TYPE_BOTH;
    }
    /**
     * Is prices include tax?
     * @param mixed $store
     * @return bool
     */
    public function priceIncludesTax($store = null)
    {
        return $this->taxConfig->priceIncludesTax($store);
    }
}