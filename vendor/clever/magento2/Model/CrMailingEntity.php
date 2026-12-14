<?php

namespace CleverReach\CleverReachIntegration\Model;

use Magento\Framework\Model\AbstractModel;

/**
 * Class CrMailingEntity
 *
 * @package CleverReach\CleverReachIntegration\Model
 */
class CrMailingEntity extends AbstractModel
{
    /**
     * Model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(ResourceModel\CrMailingEntity::class);
    }
}
