<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Class SearchSynonymsSaveCommitAfter
 * @package Wyomind\ElasticsearchCore\Observer
 */
class SearchSynonymsSaveCommitAfter implements ObserverInterface
{

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        // Work in progress
        // $object = $observer->getEvent()->getData("object");
        // $this->synonymGroupRepositoryFactory->create()->generateSynonymsFile();
    }
}
