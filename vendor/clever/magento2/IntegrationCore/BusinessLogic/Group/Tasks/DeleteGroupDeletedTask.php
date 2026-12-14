<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Tasks;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Task;

class DeleteGroupDeletedTask extends Task
{
    const CLASS_NAME = __CLASS__;
    const GROUP_DELETED_HANDLER = 'GroupDeletedHandler';

    /**
     * @return void
     */
    public function execute()
    {
        $queueItem = $this->getQueueService()->findLatestByType(self::GROUP_DELETED_HANDLER, '', true);
        $this->reportProgress(30);

        if ($queueItem) {
            $this->getQueueService()->deleteQueueItemFromStorage($queueItem, true);
        }

        $this->reportProgress(100);
    }

    /**
     * @return QueueService
     */
    private function getQueueService()
    {
        /** @var QueueService $queueService */
        $queueService = ServiceRegister::getService(QueueService::CLASS_NAME);

        return $queueService;
    }
}
