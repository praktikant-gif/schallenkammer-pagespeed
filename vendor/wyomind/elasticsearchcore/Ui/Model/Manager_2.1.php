<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Ui\Model;

use Magento\Framework\Config\CacheInterface;
use Magento\Framework\Data\Argument\InterpreterInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\UiComponent\ArrayObjectFactory;
use Magento\Framework\View\Element\UiComponent\Config\DomMergerInterface;
use Magento\Framework\View\Element\UiComponent\Config\FileCollector\AggregatedFileCollectorFactory;
use Magento\Framework\View\Element\UiComponent\Config\ManagerInterface;
use Magento\Framework\View\Element\UiComponent\Config\Provider\Component\Definition;
use Magento\Framework\View\Element\UiComponent\Config\ReaderFactory;
use Magento\Ui\Model\Manager;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Helper\Session;
/**
 * Class Manager_2_1
 * @package Wyomind\ElasticsearchCore\Ui\Model
 */
class Manager_2_1 extends Manager
{
    public $_sessionHelper = null;
    public $_indexerHelper = null;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind, Definition $componentConfigProvider, DomMergerInterface $domMerger, ReaderFactory $readerFactory, ArrayObjectFactory $arrayObjectFactory, AggregatedFileCollectorFactory $aggregatedFileCollectorFactory, CacheInterface $cache, InterpreterInterface $argumentInterpreter)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $construct = "__construct";
        // in order to bypass the compiler
        parent::$construct($componentConfigProvider, $domMerger, $readerFactory, $arrayObjectFactory, $aggregatedFileCollectorFactory, $cache, $argumentInterpreter);
    }
    /**
     * @param string $name
     * @return $this|ManagerInterface
     * @throws LocalizedException
     */
    public function prepareData($name)
    {
        parent::prepareData($name);
        if ($name == 'elasticsearchcore_browse') {
            $data = $this->getData($name);
            list($type, $indice, $storeCode, $storeId) = $this->_sessionHelper->getBrowseData();
            if ($indice == null) {
                return $this;
            }
            $columns =& $data['elasticsearchcore_browse']['children']['columns']['children'];
            $indexer = $this->_indexerHelper->getIndexer($type);
            $columns = array_merge($columns, $indexer->getBrowseColumns($storeId));
            $this->componentsData->offsetSet($name, $data);
        }
        return $this;
    }
}