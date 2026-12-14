<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Field\DTO\Field\Transformers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Data\ReduceTransformer;

/**
 * Class SubmitTransformer
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Field\DTO\Field\Transformers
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
            'type',
            'group_id',
            'description',
            'preview_value',
            'default_value',
        );
    }
}
