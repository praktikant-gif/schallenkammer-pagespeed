<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel;

/**
 * Class ArchiveEntity
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel
 */
class ArchiveEntity extends BaseEntity
{
    /**
     * Resource model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('cleverreach_archived_entity', 'id');
    }
}
