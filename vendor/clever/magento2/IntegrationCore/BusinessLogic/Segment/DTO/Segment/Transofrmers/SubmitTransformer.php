<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\DTO\Segment\Transofrmers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Data\ReduceTransformer;

/**
 * Class SubmitTransformer
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\DTO\Segment\Transofrmers
 */
class SubmitTransformer extends ReduceTransformer
{
    /**
     * @inheritDoc
     */
    protected static function getAllowedKeys()
    {
        return array(
            'name',
            'rules',
        );
    }
}
