<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Cron;

use Magento\Cron\Model\Schedule;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\StoreManagerInterface\Proxy;
use Wyomind\ElasticsearchCore\Helper\Config;
use Wyomind\ElasticsearchCore\Helper\Server;
/**
 * Class CheckElasticsearchServerStatus
 */
class CheckElasticsearchServerStatus
{
    public $_storeManager = null;
    public $_serverHelper = null;
    public $_configHelper = null;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
    }
    /**
     * @param Schedule $schedule
     */
    public function execute(Schedule $schedule)
    {
        // Global scope
        $cleanCache = $this->_serverHelper->updateServerCron();
        // Other scopes
        foreach ($this->_storeManager->getStores() as $store) {
            $storeId = $store->getStoreId();
            $storeCode = $store->getCode();
            $cleanCache |= $this->_serverHelper->updateServerCron($storeId, $storeCode);
        }
        if ($cleanCache) {
            $this->_configHelper->cleanCache();
        }
    }
}