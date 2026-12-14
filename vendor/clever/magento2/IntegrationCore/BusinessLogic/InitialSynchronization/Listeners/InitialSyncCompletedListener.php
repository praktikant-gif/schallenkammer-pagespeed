<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Listeners;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\AppState\Contracts\AppStateService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\AppState\StateRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\AppState\States\Dashboard;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Language\Translator;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Notification\Contracts\NotificationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Notification\DTO\Notification;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\ServiceNotRegisteredException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\GuidProvider;

/**
 * Class InitialSyncCompletedListener
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Listeners
 */
class InitialSyncCompletedListener
{
    const CLASS_NAME = __CLASS__;

    /**
     * Push notification when initial sync finished
     *
     * @return void
     */
    public static function handle()
    {
        try {
            /** @var NotificationService $notificationService */
            $notificationService = ServiceRegister::getService(NotificationService::CLASS_NAME);
            $notification = new Notification(GuidProvider::getInstance()->generateGuid(), 'initialSyncCompleted');
            $notification->setDescription(Translator::translate('initialSyncCompleted'));
            $notification->setDate(new \DateTime());
            $notificationService->push($notification);
        } catch (ServiceNotRegisteredException $exception) {
            Logger::logInfo("Notifications are not supported. {$exception->getMessage()}");
        }


        /** @var AppStateService $appStateService */
        $appStateService = ServiceRegister::getService(AppStateService::CLASS_NAME);
        $context = $appStateService->getStateContext();
        $context->changeState();

        $appStateService->setStateContext($context);
    }
}
