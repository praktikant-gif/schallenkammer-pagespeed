<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Model\ResourceModel\Changelog;

use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Psr\Log\LoggerInterface;
use Wyomind\ElasticsearchCore\Model\Changelog;
/**
 * Class Collection
 * @package Wyomind\ElasticsearchCore\Model\ResourceModel\Changelog
 */
class Collection extends AbstractCollection
{
    public $indexerRegistry;
    /**
     * @var array
     */
    private $indexersToWait = ["catalog_product_price", "cataloginventory_stock"];
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        ManagerInterface $eventManager,
        /** @delegation off */
        ?AdapterInterface $connection = null,
        ?AbstractDb $resource = null
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($entityFactory, $logger, $fetchStrategy, $eventManager, $connection, $resource);
    }
    /**
     * Define resource model
     */
    protected function _construct()
    {
        $this->_init('Wyomind\\ElasticsearchCore\\Model\\Changelog', 'Wyomind\\ElasticsearchCore\\Model\\ResourceModel\\Changelog');
    }
    /**
     * @param $where
     * @return string
     */
    public function addCreatingBeforeIndexerFilters($where)
    {
        $dates = [];
        foreach ($this->indexersToWait as $indexerId) {
            $indexer = $this->indexerRegistry->get($indexerId);
            $dates[] = $indexer->getLatestUpdated();
        }
        $dates = array_unique($dates);
        $dates = array_filter($dates);
        foreach ($dates as $date) {
            if ($where != "") {
                $where .= " AND ";
            }
            $where .= " created_at < '" . $date . "'";
        }
        return $where;
    }
    /**
     * @param $where
     * @return string
     */
    public function addWaitingForIndexerFilters($where)
    {
        $dates = [];
        foreach ($this->indexersToWait as $indexerId) {
            $indexer = $this->indexerRegistry->get($indexerId);
            $dates[] = $indexer->getLatestUpdated();
        }
        $dates = array_unique($dates);
        $dates = array_filter($dates);
        if (!empty($dates)) {
            if ($where != "") {
                $where .= " AND ";
            }
            $wheres = [];
            foreach ($dates as $date) {
                $wheres[] = " created_at >= '" . date('Y-m-d H:i:s', strtotime($date) + 60) . "'";
            }
            $where .= "(" . implode(' OR ', $wheres) . ")";
        }
        return $where;
    }
    /**
     * @param $type
     * @param $event
     * @return int
     */
    public function getNbEntities($type, $event)
    {
        $where = Changelog::ENTITY_TYPE . "='" . $type . "'";
        if ($event != null) {
            $where .= " AND " . Changelog::EVENT . "='" . $event . "'";
        }
        if ($event != 'delete') {
            $where = $this->addCreatingBeforeIndexerFilters($where);
        }
        $this->getSelect()->where($where);
        return $this->getSize();
    }
    /**
     * @param $type
     * @param $event
     * @return int
     */
    public function getNbEntitiesWaitingForIndexers($type)
    {
        $where = Changelog::ENTITY_TYPE . "='" . $type . "'";
        $where .= " AND " . Changelog::EVENT . "='update'";
        // 'delete' doesn't need to wait
        $where = $this->addWaitingForIndexerFilters($where);
        $this->getSelect()->where($where);
        return $this->getSize();
    }
    /**
     * @param $type
     * @param $event
     * @return array
     */
    public function getEntityIds($type, $event)
    {
        $entityIds = [];
        $where = Changelog::ENTITY_TYPE . "='" . $type . "'";
        if ($event != null) {
            $where .= " AND " . Changelog::EVENT . "='" . $event . "'";
        }
        if ($event != 'delete') {
            $where = $this->addCreatingBeforeIndexerFilters($where);
        }
        $this->getSelect()->where($where);
        foreach ($this->getItems() as $item) {
            $entityIds[$item[Changelog::ID]] = $item[Changelog::ENTITY_ID];
        }
        return $entityIds;
    }
    /**
     * @param $changelogIds
     */
    public function removeIds($changelogIds)
    {
        $request = "DELETE FROM " . $this->getMainTable() . " WHERE " . Changelog::ID . " IN ('" . implode("','", $changelogIds) . "')";
        $this->getConnection()->query($request);
    }
    /**
     * @param $type
     */
    public function removeType($type)
    {
        $request = "DELETE FROM " . $this->getMainTable() . " WHERE " . Changelog::ENTITY_TYPE . " = '" . $type . "'";
        $this->getConnection()->query($request);
    }
}