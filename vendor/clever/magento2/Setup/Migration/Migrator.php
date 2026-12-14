<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;
use CleverReach\CleverReachIntegration\Setup\Migration\Exceptions\APICredentialsNotPresentException;
use CleverReach\CleverReachIntegration\Setup\Migration\Exceptions\FailedToExecuteMigrationStepException;
use CleverReach\CleverReachIntegration\Setup\Migration\Steps\CreateSchedules;
use CleverReach\CleverReachIntegration\Setup\Migration\Steps\EnqueueInitialSyncTask;
use CleverReach\CleverReachIntegration\Setup\Migration\Steps\MigrateAPICredentials;
use CleverReach\CleverReachIntegration\Setup\Migration\Steps\MigrateCleverReachWebhooksData;
use CleverReach\CleverReachIntegration\Setup\Migration\Steps\MigrateDynamicContentData;
use CleverReach\CleverReachIntegration\Setup\Migration\Steps\MigrateGroupId;
use CleverReach\CleverReachIntegration\Setup\Migration\Steps\SaveUserInfo;
use CleverReach\CleverReachIntegration\Setup\Migration\Steps\SetDefaultSyncConfig;
use CleverReach\CleverReachIntegration\Setup\Migration\Steps\Step;

/**
 * Class Migrator
 *
 * @package CleverReach\CleverReachIntegration\Setup
 */
class Migrator
{
    /**
     * @var string[]
     */
    protected static $migrationSteps = [
        MigrateAPICredentials::class,
        SaveUserInfo::class,
        MigrateGroupId::class,
        MigrateCleverReachWebhooksData::class,
        MigrateDynamicContentData::class,
        CreateSchedules::class,
        SetDefaultSyncConfig::class,
        EnqueueInitialSyncTask::class
    ];
    /** @var DatabaseHandler  */
    private $databaseHandler;

    /**
     * Migrator constructor.
     *
     * @param DatabaseHandler $databaseHandler
     */
    public function __construct(DatabaseHandler $databaseHandler)
    {
        $this->databaseHandler = $databaseHandler;
    }

    /**
     * Execute migration steps.
     *
     * @return void
     */
    public function migrate(): void
    {
        try {
            foreach (self::$migrationSteps as $step) {
                /** @var Step $executor */
                $executor = new $step();
                $executor->execute($this->databaseHandler);
            }
        } catch (FailedToExecuteMigrationStepException $e) {
            Logger::logError('Failed to update plugin to version 3.0.0 because: ' . $e->getMessage());
            return;
        } catch (APICredentialsNotPresentException $e) {
            // If API credentials are not present in cleverreach_config table
            // other migration steps should not be executed.
            Logger::logInfo('Successfully executed migration, API credentials not present in cleverreach_config table.');
            return;
        }

        Logger::logInfo('Successfully executed migration.');
    }
}
