<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;
use Wyomind\ElasticsearchCore\Helper\JsonConfig;
use Wyomind\ElasticsearchCore\Model\Index;
/**
 * Class SaveConfig
 * @package Wyomind\ElasticsearchCore\Observer
 */
class SaveConfig implements ObserverInterface
{
    public $_storeManager = null;
    public $_jsonConfigHelper = null;
    public $modelIndex;
    /**
     * @var array
     */
    protected $invalidate;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        /** @delegation off */
        array $invalidate = []
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $this->invalidate = $invalidate;
    }
    /**
     * @param Observer $observer
     */
    public function execute(Observer $observer)
    {
        $changedPaths = $observer->getEvent()->getData('changed_paths');
        $paths = [];
        foreach ($changedPaths as $path) {
            $explodedPath = explode('/', $path);
            array_shift($explodedPath);
            $paths[] = implode('/', $explodedPath);
        }
        if (count($paths)) {
            foreach ($this->invalidate as $type => $invalidatePaths) {
                foreach ($paths as $path) {
                    foreach ($invalidatePaths as $invalidatePath) {
                        if (preg_match('|' . $invalidatePath . '|', $path)) {
                            // invalidate $type
                            $index = $this->modelIndex->loadByIndexerId($type);
                            $index->setStatus(Index::INVALIDATED);
                            $index->save();
                            break 2;
                        }
                    }
                }
            }
        }
        $storeId = $observer->getStore();
        $storeCodes = [];
        if ($storeId) {
            // Store view
            $store = $this->_storeManager->getStore($storeId);
            $storeCodes = [$store->getCode()];
        } else {
            // Default Config
            $stores = $this->_storeManager->getStores();
            foreach ($stores as $store) {
                $storeCodes[] = $store->getCode();
            }
        }
        foreach ($storeCodes as $code) {
            $this->_jsonConfigHelper->saveConfig($code);
        }
    }
}