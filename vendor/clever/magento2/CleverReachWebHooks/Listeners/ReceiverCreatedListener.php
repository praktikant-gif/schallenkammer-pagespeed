<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners;

use CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers\ReceiverCreatedHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Events\ReceiverCreatedEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueStorageUnavailableException;

/**
 * Class ReceiverCreatedListener
 *
 * @package CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners
 */
class ReceiverCreatedListener extends Listener
{
    /**
     * Handles event
     *
     * @param ReceiverCreatedEvent $event
     * @throws QueueStorageUnavailableException
     * @throws QueryFilterInvalidParamException
     */
    public static function handle(ReceiverCreatedEvent $event): void
    {
        static::enqueue(new ReceiverCreatedHandler($event->getReceiverId()));
    }
}
