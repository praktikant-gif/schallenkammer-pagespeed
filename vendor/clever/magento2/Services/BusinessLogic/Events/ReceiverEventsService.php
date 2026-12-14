<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Events;

use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\ReceiverEventsService as BaseReceiverEventsService;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Class ReceiverEventsService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Events
 */
class ReceiverEventsService extends BaseReceiverEventsService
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
     * @throws NoSuchEntityException
     */
    public function getEventUrl(): string
    {
        return $this->url->getFrontUrl('cleverreach/webhook/receivereventwebhook');
    }
}
