<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Blacklist\Transformers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Data\ReduceTransformer;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Data\DataTransferObject;

/**
 * Class SubmitTransformer
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Blacklist\Transformers
 */
class SubmitTransformer extends ReduceTransformer
{
    /**
     * @inheritDoc
     */
    public static function transform(DataTransferObject $transformable)
    {
        $data = parent::transform($transformable);
        static::trim($data);

        return $data;
    }

    /**
     * @inheritDoc
     */
    protected static function getAllowedKeys()
    {
        return array(
            'email',
            'comment',
        );
    }
}
