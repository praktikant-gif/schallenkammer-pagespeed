<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners;

use CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers\ReceiverUnsubscribedHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Events\ReceiverUnsubscribedEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueStorageUnavailableException;

/**
 * Class ReceiverUnsubscribedListener
 *
 * @package CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners
 */
class ReceiverUnsubscribedListener extends Listener
{
    /**
     * Handles event
     *
     * @param ReceiverUnsubscribedEvent $event
     * @throws QueueStorageUnavailableException
     * @throws QueryFilterInvalidParamException
     */
    public static function handle(ReceiverUnsubscribedEvent $event): void
    {
        static::enqueue(new ReceiverUnsubscribedHandler($event->getReceiverId()));
    }
}
