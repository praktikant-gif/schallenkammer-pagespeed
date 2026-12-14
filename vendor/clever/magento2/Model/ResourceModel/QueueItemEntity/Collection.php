<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel\QueueItemEntity;

use CleverReach\CleverReachIntegration\Model\QueueItemEntity;
use CleverReach\CleverReachIntegration\Model\ResourceModel\QueueItemEntity as QueueItemEntityResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Class Collection
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel\QueueItemEntity
 */
class Collection extends AbstractCollection
{
    /**
     * Collection initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(QueueItemEntity::class, QueueItemEntityResourceModel::class);
    }
}
