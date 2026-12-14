<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Notification\Contracts\NotificationService as NotificationServiceInterface;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Notification\DTO\Notification;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Language\Translator;
use Magento\Framework\Notification\NotifierInterface;

class NotificationService implements NotificationServiceInterface
{
    /**
     * @var NotifierInterface
     */
    private $notifierPool;

    /**
     * NotificationService constructor.
     *
     * @param NotifierInterface $notifierPool
     */
    public function __construct(NotifierInterface $notifierPool)
    {
        $this->notifierPool = $notifierPool;
    }

    /**
     * @param Notification $notification
     */
    public function push(Notification $notification): void
    {
        $this->notifierPool->addNotice(
            Translator::translate($notification->getName() . 'Title'),
            $notification->getDescription(),
            $notification->getUrl()
        );
    }
}
