<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Modifier\Value;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Modifier\Modifier;

/**
 * Class Increment
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Modifier\Value
 */
class Increment extends Modifier
{
    /**
     * @inheritDoc
     */
    public function getType()
    {
        return '+';
    }
}
