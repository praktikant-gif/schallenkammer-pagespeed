<?php

namespace CleverReach\CleverReachIntegration\Model;

use CleverReach\CleverReachIntegration\Model\ResourceModel\DataResourcesEntity as DataResourcesEntityResourceModel;

/**
 * Class DataResourcesEntity
 *
 * @package CleverReach\CleverReachIntegration\Model
 */
class DataResourcesEntity extends BaseEntity
{
    /**
     * Model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(DataResourcesEntityResourceModel::class);
    }
}
