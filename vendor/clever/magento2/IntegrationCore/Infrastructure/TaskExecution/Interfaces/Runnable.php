<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Interfaces;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Interfaces\Serializable;

/**
 * Interface Runnable.
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Interfaces
 */
interface Runnable extends Serializable
{
    /**
     * Starts runnable run logic
     *
     * @return void
     */
    public function run();
}
