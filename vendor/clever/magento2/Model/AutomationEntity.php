<?php

namespace CleverReach\CleverReachIntegration\Model;

use CleverReach\CleverReachIntegration\Model\ResourceModel\AutomationEntity as AutomationEntityResourceModel;

/**
 * Class AutomationEntity
 *
 * @package CleverReach\CleverReachIntegration\Model
 */
class AutomationEntity extends BaseEntity
{
    /**
     * Model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(AutomationEntityResourceModel::class);
    }
}
