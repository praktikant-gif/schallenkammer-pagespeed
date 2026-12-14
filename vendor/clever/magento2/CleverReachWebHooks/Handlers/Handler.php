<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Contracts\BufferingEventsHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Contracts\GroupService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Http\Proxy;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Interfaces\Serializable;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Serializer;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Task;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\SubscriberService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Uninstall\UninstallService;
use Exception;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Class Handler
 *
 * @package CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers
 */
abstract class Handler extends Task
{
    /**
     * @var string
     */
    protected $receiverId;

    /**
     * Handler constructor.
     *
     * @param string $receiverId
     */
    public function __construct(string $receiverId)
    {
        $this->receiverId = $receiverId;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return Handler|Serializable|static
     */
    public static function fromArray(array $data)
    {
        return new static($data['receiverId']);
    }

    /**
     * @return string
     */
    public function serialize(): string
    {
        return Serializer::serialize($this->receiverId);
    }

    /**
     * @param string $serialized
     */
    public function unserialize($serialized): void
    {
        $this->receiverId = (string)Serializer::unserialize($serialized);
    }

    /**
     * @return array|string[]
     */
    public function toArray(): array
    {
        return [
            'receiverId' => $this->receiverId
        ];
    }

    /**
     * Retrieves receiver
     *
     * @param string $groupId
     * @param string $receiverId
     *
     * @return Receiver
     *
     * @throws FailedToRefreshAccessToken
     * @throws FailedToRetrieveAuthInfoException
     * @throws HttpCommunicationException
     * @throws HttpRequestException
     */
    protected function getReceiver(string $groupId, string $receiverId): Receiver
    {
        return $this->getReceiverProxy()->getReceiver($groupId, $receiverId);
    }

    /**
     * @return Proxy
     */
    protected function getReceiverProxy(): Proxy
    {
        /** @var Proxy $proxy */
        $proxy = ServiceRegister::getService(Proxy::CLASS_NAME);

        return $proxy;
    }

    /**
     * Handles subscriber update/create event
     *
     * @param Receiver $receiver
     * @param Receiver|null $subscriber
     *
     * @throws NoSuchEntityException
     */
    protected function handleSubscriberUpdateOrCreateEvent(Receiver $receiver, ?Receiver $subscriber): void
    {
        if (!$this->isReceiverActive($receiver)) {
            return;
        }

        $this->createOrUpdateSubscriber($receiver, $subscriber);
    }

    /**
     * Returns receiver active status
     *
     * @param Receiver $receiver
     *
     * @return bool
     */
    protected function isReceiverActive(Receiver $receiver): bool
    {
        // @phpstan-ignore-next-line
        return ($receiver->getDeactivated() !== null && $receiver->getDeactivated()->getTimestamp() !== 0)
            // @phpstan-ignore-next-line
            || ($receiver->getActivated() !== null && $receiver->getActivated()->getTimestamp() !== 0);
    }

    /**
     * Creates or updates user webhook
     *
     * @param Receiver $receiver
     * @param Receiver|null $subscriber
     *
     * @throws NoSuchEntityException
     * @throws Exception
     */
    protected function createOrUpdateSubscriber(Receiver $receiver, Receiver $subscriber = null): void
    {
        if ($subscriber && !empty($subscriber->getEmail())) {
            $this->getSubscriberService()->updateSubscriber($receiver);
        } else {
            $this->getSubscriberService()->createSubscriber($receiver);
        }
    }

    /**
     * @return SubscriberService
     */
    protected function getSubscriberService(): SubscriberService
    {
        /** @var SubscriberService $subscriberService */
        $subscriberService = ServiceRegister::getService(SubscriberService::class);

        return $subscriberService;
    }

    /**
     * Handles subscriber unsubscribe event webhook
     *
     * @param Receiver $receiver
     * @param Receiver $subscriber
     *
     * @throws Exception
     */
    protected function handleSubscriberUnsubscribeEvent(Receiver $receiver, Receiver $subscriber): void
    {
        $this->getSubscriberService()->updateSubscriber($receiver);
    }

    /**
     * @return GroupService
     */
    protected function getGroupService(): GroupService
    {
        /** @var GroupService $groupService */
        $groupService = ServiceRegister::getService(GroupService::class);

        return $groupService;
    }

    /**
     * @return BufferingEventsHandler
     */
    protected function getBufferHandler(): BufferingEventsHandler
    {
        /** @var BufferingEventsHandler $handler */
        $handler = ServiceRegister::getService(BufferingEventsHandler::CLASS_NAME);

        return $handler;
    }

    /**
     * @return UninstallService
     */
    protected function getUninstallService(): UninstallService
    {
        /** @var UninstallService $uninstallService */
        $uninstallService = ServiceRegister::getService(UninstallService::class);

        return $uninstallService;
    }
}
