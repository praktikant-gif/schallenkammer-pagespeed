<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Tasks;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\GroupEventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Tasks\Context\ExecutionContext;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Tasks\RegisterEventTask;

/**
 * Class RegisterGroupEventsTask
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Tasks
 */
class RegisterGroupEventsTask extends RegisterEventTask
{
    const CLASS_NAME = __CLASS__;

    /**
     * RegisterGroupEventsTask constructor.
     */
    public function __construct()
    {
        parent::__construct(new ExecutionContext(GroupEventsService::CLASS_NAME));
    }

    protected static function createTask(array $tasks, $initialProgress)
    {
        return new static();
    }
}
