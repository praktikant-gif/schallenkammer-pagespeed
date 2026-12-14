<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners;

use CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers\GroupDeletedHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Events\GroupDeletedEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueStorageUnavailableException;

class GroupDeletedListener extends Listener
{
    /**
     * Handles event
     *
     * @param GroupDeletedEvent $event
     * @throws QueueStorageUnavailableException
     */
    public static function handle(GroupDeletedEvent $event): void
    {
        static::enqueue(new GroupDeletedHandler($event->getGroupId()));
    }
}
