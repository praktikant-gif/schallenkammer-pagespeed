<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\EventsService;

/**
 * Class FormEventsService
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form
 */
abstract class FormEventsService extends EventsService
{
    const CLASS_NAME = __CLASS__;

    /**
     * @inheritDoc
     */
    public function getType()
    {
        return 'form';
    }
}
