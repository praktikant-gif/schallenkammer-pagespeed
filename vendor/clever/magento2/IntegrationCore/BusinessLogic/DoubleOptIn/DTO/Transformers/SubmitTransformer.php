<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DoubleOptIn\DTO\Transformers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Data\ReduceTransformer;

/**
 * Class SubmitTransformer
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DoubleOptIn\DTO\Transformers
 */
class SubmitTransformer extends ReduceTransformer
{
    /**
     * @inheritDoc
     */
    protected static function getAllowedKeys()
    {
        return array(
            'email',
            'doidata'
        );
    }
}
