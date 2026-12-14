<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Interfaces;

/**
 * Interface Serializable
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Interfaces
 */
interface Serializable 
{
    /**
     * Transforms array into an serializable object,
     *
     * @param mixed[] $array Data that is used to instantiate serializable object.
     *
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Interfaces\Serializable
     *      Instance of serialized object.
     */
    public static function fromArray(array $array);

    /**
     * Transforms serializable object into an array.
     *
     * @return mixed[] Array representation of a serializable object.
     */
    public function toArray();
}
