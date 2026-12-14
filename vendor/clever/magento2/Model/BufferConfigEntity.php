<?php

namespace CleverReach\CleverReachIntegration\Model;

use Magento\Framework\Model\AbstractModel;

/**
 * Class BufferConfigEntity
 *
 * @package CleverReach\CleverReachIntegration\Model
 */
class BufferConfigEntity extends AbstractModel
{
    /**
     * Model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(ResourceModel\BufferConfigEntity::class);
    }
}
