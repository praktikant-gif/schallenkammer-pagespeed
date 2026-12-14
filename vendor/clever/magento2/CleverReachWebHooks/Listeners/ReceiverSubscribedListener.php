<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners;

use CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers\ReceiverSubscribedHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Events\ReceiverSubscribedEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueStorageUnavailableException;

/**
 * Class ReceiverSubscribedListener
 *
 * @package CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners
 */
class ReceiverSubscribedListener extends Listener
{
    /**
     * Handles event
     *
     * @param ReceiverSubscribedEvent $event
     * @throws QueueStorageUnavailableException
     * @throws QueryFilterInvalidParamException
     */
    public static function handle(ReceiverSubscribedEvent $event): void
    {
        static::enqueue(new ReceiverSubscribedHandler($event->getReceiverId()));
    }
}
