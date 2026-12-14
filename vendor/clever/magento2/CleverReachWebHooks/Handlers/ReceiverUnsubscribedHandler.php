<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Events\Event;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\AbortTaskExecutionException;
use Exception;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Class ReceiverUnsubscribedHandler
 *
 * @package CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers
 */
class ReceiverUnsubscribedHandler extends Handler
{
    /**
     * @throws AbortTaskExecutionException
     * @throws NoSuchEntityException
     * @throws FailedToRefreshAccessToken
     * @throws FailedToRetrieveAuthInfoException
     * @throws HttpCommunicationException
     * @throws HttpRequestException
     * @throws Exception
     */
    public function execute(): void
    {
        $receiver = $this->getReceiver($this->getGroupService()->getId(), $this->receiverId);
        $subscriber = $this->getSubscriberService()->getReceiver($receiver->getEmail());

        if ($subscriber === null) {
            throw new AbortTaskExecutionException(sprintf("Receiver [%s] cannot be unsubscribed.", $receiver->getEmail()));
        }

        $this->reportProgress(60);
        $this->handleSubscriberUpdateOrCreateEvent($receiver, $subscriber);
        $this->getBufferHandler()->handle(Event::subscriberUnsubscribed($receiver->getEmail()));
        $this->reportProgress(100);
    }
}
