<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\Steps;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Contracts\SyncSettingsService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings\SubscriberSyncSettings;
use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;
use CleverReach\CleverReachIntegration\Setup\Migration\Exceptions\FailedToExecuteMigrationStepException;
use Exception;

/**
 * Class SetDefaultSyncConfig
 *
 * @package CleverReach\CleverReachIntegration\Setup\Migration\Steps
 */
class SetDefaultSyncConfig extends Step
{
    /**
     * Set default sync configuration.
     *
     * @param DatabaseHandler $db
     * @throws FailedToExecuteMigrationStepException
     */
    public function execute(DatabaseHandler $db): void
    {
        try {
            $this->getSyncConfigService()->setEnabledServices([new SubscriberSyncSettings()]);
        } catch (Exception $e) {
            throw new FailedToExecuteMigrationStepException(
                'Failed to execute SetDefaultSyncConfig step because: ' . $e->getMessage()
            );
        }
    }

    /**
     * @return SyncSettingsService
     */
    private function getSyncConfigService(): SyncSettingsService
    {
        /** @var SyncSettingsService $syncSettingsService */
        $syncSettingsService = ServiceRegister::getService(SyncSettingsService::CLASS_NAME);

        return $syncSettingsService;
    }
}
