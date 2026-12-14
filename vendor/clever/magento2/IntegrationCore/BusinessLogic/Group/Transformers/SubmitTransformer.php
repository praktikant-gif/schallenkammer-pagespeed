<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Transformers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Data\ReduceTransformer;

class SubmitTransformer extends ReduceTransformer
{
    /**
     * @inheritDoc
     */
    protected static function getAllowedKeys()
    {
        return array(
            'name',
            'locked',
            'backup',
            'receiver_info'
        );
    }
}
