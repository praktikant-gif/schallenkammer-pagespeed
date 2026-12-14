<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\MigrationFormsTask;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Tasks\CacheFormsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Tasks\RegisterFormEventsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\CompositeTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Task;

class MigrationFormsTask extends CompositeTask
{
    /**
     * ConnectTask constructor.
     */
    public function __construct()
    {
        parent::__construct(
            [
                CacheFormsTask::CLASS_NAME => 50,
                RegisterFormEventsTask::CLASS_NAME => 50,
            ]
        );
    }

    /**
     * @inheritDoc
     */
    protected function createSubTask($taskKey): Task
    {
        /** @var Task $task */
        $task = new $taskKey();

        return $task;
    }
}
