<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers;

use Exception;

/**
 * Class ReceiverUpdatedHandler
 *
 * @package CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers
 */
class ReceiverUpdatedHandler extends Handler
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
