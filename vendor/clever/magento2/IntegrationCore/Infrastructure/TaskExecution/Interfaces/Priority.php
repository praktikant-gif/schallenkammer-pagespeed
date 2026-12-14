<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Interfaces;

/**
 * Interface Priority
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Interfaces
 */
interface Priority
{
    /**
     * Indicates 'low' queue item execution priority.
     */
    const LOW = 1;
    /**
     * Indicates 'normal' queue item execution priority.
     */
    const NORMAL = 100;
    /**
     * Indicates 'high' queue item execution priority.
     */
    const HIGH = 1000;
}
