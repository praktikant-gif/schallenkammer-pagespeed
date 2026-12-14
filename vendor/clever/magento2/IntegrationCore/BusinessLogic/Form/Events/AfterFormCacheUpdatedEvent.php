<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Events;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Entities\Form;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\Events\Event;

/**
 * Class AfterFormCacheUpdatedEvent
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Events
 */
class AfterFormCacheUpdatedEvent extends Event
{
    const CLASS_NAME = __CLASS__;
    /**
     * @var \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Entities\Form
     */
    private $form;

    /**
     * AfterFormCacheUpdatedEvent constructor.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Entities\Form $form
     */
    public function __construct(Form $form)
    {
        $this->form = $form;
    }

    /**
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Entities\Form
     */
    public function getForm()
    {
        return $this->form;
    }
}
