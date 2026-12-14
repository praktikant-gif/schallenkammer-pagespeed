<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Events;

use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\FormEventsService as BaseFormEventsService;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Class FormEventsService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Events
 */
class FormEventsService extends BaseFormEventsService
{
    /**
     * @var Url
     */
    private $url;

    /**
     * ReceiverEventsService constructor.
     *
     * @param Url $url
     */
    public function __construct(Url $url)
    {
        $this->url = $url;
    }

    /**
     * @inheritDoc
     *
     * @throws NoSuchEntityException
     */
    public function getEventUrl(): string
    {
        return $this->url->getFrontUrl('cleverreach/webhook/formeventwebhook');
    }
}
