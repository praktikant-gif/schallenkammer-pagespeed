<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\MigrationInitialSync;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\Components\GroupSynchronization;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\InitialSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Task;

/**
 * Class MigrationInitialSyncTask
 *
 * @package CleverReach\CleverReachIntegration\Setup\MigrationInitialSync
 */
class MigrationInitialSyncTask extends InitialSyncTask
{
    /**
     * @param string $taskKey
     *
     * @return Task|GroupSync|mixed|string
     */
    protected function createSubTask($taskKey)
    {
        if ($taskKey === GroupSynchronization::class) {
            return new GroupSync();
        }

        return parent::createSubTask($taskKey);
    }
}
