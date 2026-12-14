<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel\ScheduleEntity;

use CleverReach\CleverReachIntegration\Model\ResourceModel\ScheduleEntity as ScheduleEntityResourceModel;
use CleverReach\CleverReachIntegration\Model\ScheduleEntity;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Class Collection
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel\ScheduleEntity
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
        $this->_init(ScheduleEntity::class, ScheduleEntityResourceModel::class);
    }
}
