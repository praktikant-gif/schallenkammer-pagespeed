<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\SyncSettingsService as BaseService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;

/**
 * Class SyncSettingsService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings
 */
class SyncSettingsService extends BaseService
{
    /**
     * Retrieves all available services that can be enabled by user.
     *
     * @return mixed[]
     */
    public function getAvailableServices(): array
    {
        return [
            ServiceRegister::getService(SubscriberSyncSettings::class),
            ServiceRegister::getService(BuyerSyncSettings::class),
            ServiceRegister::getService(ContactSyncSettings::class),
        ];
    }
}
