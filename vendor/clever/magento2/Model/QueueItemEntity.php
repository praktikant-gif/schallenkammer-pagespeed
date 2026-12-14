<?php

namespace CleverReach\CleverReachIntegration\Model;

use CleverReach\CleverReachIntegration\Model\ResourceModel\QueueItemEntity as QueueItemEntityResourceModel;

/**
 * Class QueueItemEntity
 *
 * @package CleverReach\CleverReachIntegration\Model;
 */
class QueueItemEntity extends BaseEntity
{
    /**
     * Model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(QueueItemEntityResourceModel::class);
    }
}
