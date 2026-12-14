<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel;

/**
 * Class BaseEntity
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel
 */
class DataResourcesEntity extends BaseEntity
{
    /**
     * Resource model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('cleverreach_data_resources_entity', 'id');
    }
}
