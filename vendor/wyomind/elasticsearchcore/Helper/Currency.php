<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
/**
 * Frontend currency utilities
 */
class Currency extends AbstractHelper
{
    public $_storeManager = null;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind, Context $context)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context);
    }
    /**
     * Get the currency conversion rate
     * @param null $store
     * @return float
     * @throws NoSuchEntityException
     */
    public function getCurrentCurrencyRate($store = null)
    {
        $store = $this->_storeManager->getStore($store);
        return (float) $store->getCurrentCurrencyRate();
    }
}