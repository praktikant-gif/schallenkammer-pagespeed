<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners;

use CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers\ReceiverUpdatedHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Events\ReceiverUpdatedEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueStorageUnavailableException;

/**
 * Class ReceiverUpdatedListener
 *
 * @package CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners
 */
class ReceiverUpdatedListener extends Listener
{
    /**
     * Handles event
     *
     * @param ReceiverUpdatedEvent $event
     * @throws QueueStorageUnavailableException
     */
    public static function handle(ReceiverUpdatedEvent $event): void
    {
        static::enqueue(new ReceiverUpdatedHandler($event->getReceiverId()));
    }
}
