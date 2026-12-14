<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Events;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\Events\EventBus;

/**
 * Class SyncSettingsEventBus
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Events
 */
class SyncSettingsEventBus extends EventBus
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
