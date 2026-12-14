<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel\ArchiveEntity;

use CleverReach\CleverReachIntegration\Model\ArchiveEntity;
use CleverReach\CleverReachIntegration\Model\ResourceModel\ArchiveEntity as ArchiveEntityResourceModel;
use CleverReach\CleverReachIntegration\Model\ResourceModel\QueueItemEntity\Collection as QueueItemCollection;
use Magento\Framework\Api\Search\AggregationInterface;
use Magento\Framework\Api\Search\SearchResultInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Class Collection
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel\ArchiveEntity
 */
class Collection extends QueueItemCollection
{
    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(
            ArchiveEntity::class,
            ArchiveEntityResourceModel::class
        );
    }
}
