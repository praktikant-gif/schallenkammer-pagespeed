<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel\DataResourcesEntity;

use CleverReach\CleverReachIntegration\Model\DataResourcesEntity;
use CleverReach\CleverReachIntegration\Model\ResourceModel\DataResourcesEntity as DataResourcesEntityResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Class Collection
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel\ArchiveEntity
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
            DataResourcesEntity::class,
            DataResourcesEntityResourceModel::class
        );
    }
}
