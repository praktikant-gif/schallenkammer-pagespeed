<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Events;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\Events\EventBus;

class AbandonedCartEventsBus extends EventBus
{
    /**
     * Class name.
     */
    const CLASS_NAME = __CLASS__;
    /**
     * Singleton instance of this class.
     *
     * @var static
     */
    protected static $instance;
}
