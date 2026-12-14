<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers;

use Exception;

/**
 * Class ReceiverCreatedHandler
 *
 * @package CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers
 */
class ReceiverCreatedHandler extends Handler
{
    /**
     * @throws Exception
     */
    public function execute(): void
    {
        $receiver = $this->getReceiver($this->getGroupService()->getId(), $this->receiverId);
        $subscriber = $this->getSubscriberService()->getNewsletterByEmail($receiver->getEmail());

        $this->reportProgress(30);
        $this->handleSubscriberUpdateOrCreateEvent($receiver, $subscriber);
        $this->reportProgress(100);
    }
}
