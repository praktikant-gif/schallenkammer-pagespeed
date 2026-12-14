<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel\BaseEntity;

use CleverReach\CleverReachIntegration\Model\BaseEntity;
use CleverReach\CleverReachIntegration\Model\ResourceModel\BaseEntity as BaseEntityResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Class Collection
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel\BaseEntity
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
            BaseEntity::class,
            BaseEntityResourceModel::class
        );
    }
}
