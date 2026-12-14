<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Events;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\Events\EventBus;

/**
 * Class FormEventBus
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Events
 */
class FormEventBus extends EventBus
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
