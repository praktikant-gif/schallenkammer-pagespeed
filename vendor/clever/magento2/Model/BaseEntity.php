<?php

namespace CleverReach\CleverReachIntegration\Model;

use CleverReach\CleverReachIntegration\Model\ResourceModel\BaseEntity as BaseEntityResourceModel;
use Magento\Framework\Model\AbstractModel;

/**
 * Class BaseEntity
 *
 * @package CleverReach\CleverReachIntegration\Model
 */
class BaseEntity extends AbstractModel
{
    /**
     * Model initialization.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(BaseEntityResourceModel::class);
    }
}
