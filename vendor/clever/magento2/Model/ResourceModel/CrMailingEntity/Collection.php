<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel\CrMailingEntity;

use CleverReach\CleverReachIntegration\Model\CrMailingEntity;
use CleverReach\CleverReachIntegration\Model\ResourceModel\CrMailingEntity as CrMailingEntityResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Class Collection
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel\CrMailingEntity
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
            CrMailingEntity::class,
            CrMailingEntityResourceModel::class
        );
    }
}
