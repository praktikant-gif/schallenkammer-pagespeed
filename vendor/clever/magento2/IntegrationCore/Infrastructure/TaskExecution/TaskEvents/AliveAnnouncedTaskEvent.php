<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\TaskEvents;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\Events\Event;

/**
 * Class AliveAnnouncedTaskEvent.
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\TaskEvents
 */
class AliveAnnouncedTaskEvent extends Event
{
    /**
     * Fully qualified name of this class.
     */
    const CLASS_NAME = __CLASS__;
}
