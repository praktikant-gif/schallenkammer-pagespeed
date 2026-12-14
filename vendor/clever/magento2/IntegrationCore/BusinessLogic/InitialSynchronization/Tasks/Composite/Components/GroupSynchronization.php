<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\Components;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\Tasks\RegisterDynamicContentTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Tasks\CacheFormsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Tasks\CreateDefaultFormTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Tasks\RegisterFormEventsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Tasks\CreateGroupTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Tasks\DeleteGroupDeletedTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Tasks\RegisterGroupEventsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Mailing\Tasks\CreateDefaultMailing;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\RegisterReceiverEventsTask;

/**
 * Class GroupSynchronization
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\Components
 */
class GroupSynchronization extends InitialSyncSubTask
{
    const CLASS_NAME = __CLASS__;

    /**
     * GroupSynchronization constructor.
     */
    public function __construct()
    {
        parent::__construct($this->getSubTasks());
    }

    /**
     * Retrieves sub tasks.
     *
     * @return array<string,int>
     */
    protected function getSubTasks()
    {
        return array(
            CreateGroupTask::CLASS_NAME => 10,
            CreateDefaultFormTask::CLASS_NAME => 15,
            CacheFormsTask::CLASS_NAME => 40,
            CreateDefaultMailing::CLASS_NAME => 10,
            RegisterReceiverEventsTask::CLASS_NAME => 5,
            RegisterFormEventsTask::CLASS_NAME => 5,
            RegisterGroupEventsTask::CLASS_NAME => 5,
            RegisterDynamicContentTask::CLASS_NAME => 5,
            DeleteGroupDeletedTask::CLASS_NAME => 5
        );
    }
}
