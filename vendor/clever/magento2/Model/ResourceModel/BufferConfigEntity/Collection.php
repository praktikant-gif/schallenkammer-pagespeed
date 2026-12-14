<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel\BufferConfigEntity;

use CleverReach\CleverReachIntegration\Model\BufferConfigEntity;
use CleverReach\CleverReachIntegration\Model\ResourceModel\BufferConfigEntity as BufferConfigEntityResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Class Collection
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel\BufferConfigEntity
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
            BufferConfigEntity::class,
            BufferConfigEntityResourceModel::class
        );
    }
}
