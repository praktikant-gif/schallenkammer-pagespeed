<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\EventsService;

abstract class ReceiverEventsService extends EventsService
{
    const CLASS_NAME = __CLASS__;

    public function getType()
    {
        return 'receiver';
    }
}
