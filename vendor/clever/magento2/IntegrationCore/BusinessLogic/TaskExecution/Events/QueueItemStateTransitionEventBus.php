<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\TaskExecution\Events;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\Events\EventBus;

/**
 * Class QueueItemStateTransitionEventBus
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\TaskExecution\Events
 */
class QueueItemStateTransitionEventBus extends EventBus
{
    /**
     * Class name.
     */
    const CLASS_NAME = __CLASS__;

    /**
     * Instance.
     *
     * @var static
     */
    protected static $instance;
}
