<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Notification\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Notification\DTO\Notification;

/**
 * Interface NotificationService
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Notification\Contracts
 */
interface NotificationService
{
    const CLASS_NAME = __CLASS__;

    /**
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Notification\DTO\Notification $notification
     *
     * @return void
     */
    public function push(Notification $notification);
}
