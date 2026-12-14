<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Model\Indexer;

class Generic extends AbstractIndexer
{

    public $exportMethod = null;

    /**
     * @param int $storeId
     * @param array $ids
     * @return \Generator
     */
    public function export($storeId, $ids = [])
    {
        $result = [];
        if ($this->exportMethod != null) {
            $class = $this->objectManager->get($this->exportMethod[0]);
            $method = $this->exportMethod[1];
            if (method_exists($class, $method)) {
                $result = $class->$method($storeId, $ids);
            } else {
                throw new \Exception("Method $class::$method() not found.");
            }
        } else {
            throw new \Exception("Method Generic::export() doesn't exist.");
        }
        return $result;
    }

    /**
     * Get events list related to the indexer
     * Format example ['event_name' => [['indexer' => $this->type, 'action' => 'reindex']]]
     * @return array
     */
//    public function getEvents()
//    {
//        return [];
//    }

    /**
     * Get dynamic config groups
     * @return array
     */
    public function getDynamicConfigGroups()
    {
        return [];
    }
}
