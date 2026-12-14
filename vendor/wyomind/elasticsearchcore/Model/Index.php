<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Model;

class Index extends \Magento\Framework\Model\AbstractModel
{

    const INVALIDATED = 99;
    const VALID = 0;

    const statusLabel = [
        0 => "Valid",
        99 => "Invalidated"
    ];
    const statusSeverity = [
        0 => "notice",
        99 => "minor"
    ];

    /**
     * The indexer ID is the unique identifier for this collection
     *
     * @param string $indexerId
     * @return \Wyomind\ElasticsearchCore\Model\Index
     */
    public function loadByIndexerId($indexerId)
    {
        $collection = $this->getCollection()->addFieldToFilter('indexer_id', ['eq' => $indexerId]);

        return $collection->getFirstItem();
    }

    protected function _construct()
    {
        $this->_init('Wyomind\ElasticsearchCore\Model\ResourceModel\Index');
    }
}
