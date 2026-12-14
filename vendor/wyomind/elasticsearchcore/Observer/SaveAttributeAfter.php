<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Observer;

use Magento\Framework\Console\Cli;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManager;
use Wyomind\ElasticsearchCore\Helper\JsonConfig;
/**
 * Class SearchSynonymsSaveCommitAfter
 * @package Wyomind\ElasticsearchCore\Observer
 */
class SaveAttributeAfter implements ObserverInterface
{
    public $storeManager;
    public $jsonConfigHelper;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
    }
    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        foreach ($this->storeManager->getStores() as $store) {
            $storeCode = $store->getCode();
            $this->jsonConfigHelper->saveConfig($storeCode);
        }
    }
}