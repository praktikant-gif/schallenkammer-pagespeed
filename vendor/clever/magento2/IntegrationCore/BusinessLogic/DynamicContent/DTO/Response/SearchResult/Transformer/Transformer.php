<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\SearchResult\Transformer;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Data\DataTransferObject;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Data\Transformer as BaseTransformer;

/**
 * Class Transformer
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\Filter\SearchResult\Transformer
 */
class Transformer extends BaseTransformer
{
    /**
     * @inheritDoc
     */
    public static function transform(DataTransferObject $transformable)
    {
        $transformed = parent::transform($transformable);
        static::trim($transformed);

        return $transformed;
    }
}
