<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\Events;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\DTO\WebHook;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\Events\Event;

class AutomationDeactivatedEvent extends Event
{
    /**
     * Fully qualified name of this class.
     */
    const CLASS_NAME = __CLASS__;
    /**
     * Webhook that resulted in firing of this event.
     *
     * @var \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\DTO\WebHook $hook
     */
    protected $hook;

    /**
     * AutomationDeactivatedEvent constructor.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\DTO\WebHook $hook
     */
    public function __construct(WebHook $hook)
    {
        $this->hook = $hook;
    }

    /**
     * Retrieves webhook.
     *
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\DTO\WebHook
     */
    public function getHook()
    {
        return $this->hook;
    }
}
