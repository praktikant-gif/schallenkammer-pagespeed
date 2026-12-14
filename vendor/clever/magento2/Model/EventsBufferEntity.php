<?php

namespace CleverReach\CleverReachIntegration\Model;

/**
 * Class EventsBufferEntity
 *
 * @package CleverReach\CleverReachIntegration\Model
 */
class EventsBufferEntity extends BaseEntity
{
    /**
     * Model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(ResourceModel\EventsBufferEntity::class);
    }
}
