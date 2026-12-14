<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Events\Event;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use Exception;

/**
 * Class ReceiverSubscribedHandler
 *
 * @package CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers
 */
class ReceiverSubscribedHandler extends Handler
{
    /**
     * @throws Exception
     */
    public function execute(): void
    {
        $receiver = $this->getReceiver($this->getGroupService()->getId(), $this->receiverId);
        /** @var Receiver $subscriber */
        $subscriber = $this->getSubscriberService()->getNewsletterByEmail($receiver->getEmail());

        $this->createOrUpdateSubscriber($receiver, $subscriber);
        $this->getBufferHandler()->handle(Event::subscriberSubscribed($receiver->getEmail()));

        $this->reportProgress(100);
    }
}
