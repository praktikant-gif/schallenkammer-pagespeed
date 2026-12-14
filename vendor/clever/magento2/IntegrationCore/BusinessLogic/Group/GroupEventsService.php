<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\EventsService;

/**
 * Class GroupEventsService
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group
 */
abstract class GroupEventsService extends EventsService
{
    const CLASS_NAME = __CLASS__;

    /**
     * @inheritDoc
     */
    public function getType()
    {
        return 'group';
    }
}
