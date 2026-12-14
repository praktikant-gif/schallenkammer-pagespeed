<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Contracts\ReceiverService as BaseService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Singleton;

abstract class ReceiverService extends Singleton implements BaseService
{
    /**
     * Singleton instance of this class.
     *
     * @var static
     */
    protected static $instance;

    /**
     * Performs subscribe specific actions.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver $receiver
     *
     * @return void
     */
    public function subscribe(Receiver $receiver)
    {
    }

    /**
     * Performs unsubscribe specific actions.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver $receiver
     *
     * @return void
     */
    public function unsubscribe(Receiver $receiver)
    {
    }
}
