<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\MigrationInitialSync;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\Tasks\RegisterDynamicContentTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Tasks\CacheFormsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Tasks\CreateDefaultFormTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Tasks\RegisterFormEventsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Tasks\RegisterGroupEventsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\Components\InitialSyncSubTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Mailing\Tasks\CreateDefaultMailing;

/**
 * Class GroupSync
 *
 * @package CleverReach\CleverReachIntegration\Setup\MigrationInitialSync
 */
class GroupSync extends InitialSyncSubTask
{
    /**
     * GroupSync constructor.
     */
    public function __construct()
    {
        parent::__construct(self::getSubTasks());
    }

    /**
     * @return array<string, int>
     */
    protected static function getSubTasks(): array
    {
        return [
            CreateDefaultFormTask::class => 10,
            CacheFormsTask::class => 50,
            CreateDefaultMailing::class => 10,
            RegisterFormEventsTask::class => 5,
            RegisterDynamicContentTask::class => 10,
            RegisterGroupEventsTask::class => 15
        ];
    }
}
