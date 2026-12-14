<?php

namespace CleverReach\CleverReachIntegration\Model;

use CleverReach\CleverReachIntegration\Model\ResourceModel\ScheduleEntity as ScheduleEntityResourceModel;

/**
 * Class ScheduleEntity
 *
 * @package CleverReach\CleverReachIntegration\Model
 */
class ScheduleEntity extends BaseEntity
{
    /**
     * Model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(ScheduleEntityResourceModel::class);
    }
}
