<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel;

/**
 * Class EventsBufferEntity
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel
 */
class EventsBufferEntity extends BaseEntity
{
    /**
     * Resource model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('cleverreach_events_buffer_entity', 'id');
    }
}
