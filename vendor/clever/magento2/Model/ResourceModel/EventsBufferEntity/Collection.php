<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel\EventsBufferEntity;

use CleverReach\CleverReachIntegration\Model\EventsBufferEntity;
use CleverReach\CleverReachIntegration\Model\ResourceModel\EventsBufferEntity as EventsBufferEntityResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Class Collection
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel\EventsBufferEntity
 */
class Collection extends AbstractCollection
{
    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(
            EventsBufferEntity::class,
            EventsBufferEntityResourceModel::class
        );
    }
}
