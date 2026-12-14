<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Transformers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Data\ReduceTransformer;

/**
 * Class SubmitTransformer
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Transformers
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
            'url',
            'password',
            'type',
            'cors',
            'icon',
        );
    }
}
