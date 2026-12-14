<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Adminhtml\Browse;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Helper\Session;
/**
 * Class Indexes
 */
class Indexes extends Template
{
    public $_indexerHelper = null;
    public $_sessionHelper = null;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        Context $context,
        /** @delegation off */
        array $data = []
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $data);
        $this->getSelectedIndice();
    }
    /**
     * Get all indexers
     * @return array
     */
    public function getIndexers()
    {
        return $this->_indexerHelper->getAllIndexers();
    }
    /**
     * Get all indices for a specific type
     * @param $type
     * @return array
     */
    public function getIndices($type)
    {
        return $this->_indexerHelper->getIndices($type);
    }
    /**
     * Get the current indice (from the $request object)
     * @return mixed
     */
    public function getSelectedIndice()
    {
        list($type, $indice, $store, $storeId) = $this->_sessionHelper->getBrowseData();
        return $indice;
    }
}