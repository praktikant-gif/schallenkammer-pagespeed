<?php

namespace CleverReach\CleverReachIntegration\Model;

use CleverReach\CleverReachIntegration\Model\ResourceModel\ArchiveEntity as ArchiveEntityResourceModel;

/**
 * Class ArchiveEntity
 *
 * @package CleverReach\CleverReachIntegration\Model
 */
class ArchiveEntity extends BaseEntity
{
    /**
     * Model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(ArchiveEntityResourceModel::class);
    }
}
