<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel;

/**
 * Class AutomationEntity
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel
 */
class AutomationEntity extends BaseEntity
{
    /**
     * Resource model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('cleverreach_automation', 'id');
    }
}
