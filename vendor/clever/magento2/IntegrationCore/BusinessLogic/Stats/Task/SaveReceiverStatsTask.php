<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Stats\Task;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\ScheduledTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Stats\Contracts\SnapshotService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;

/**
 * Class SaveReceiverStatsTas
 *  * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Stats\Task
 */
class SaveReceiverStatsTask extends ScheduledTask
{
    /**
     * @inheritDoc
     */
    public function execute()
    {
        $this->reportProgress(5);

        /** @var SnapshotService $snapshotService */
        $snapshotService = ServiceRegister::getService(SnapshotService::CLASS_NAME);

        $snapshotService->createSnapshot();
        $this->reportProgress(50);

        $snapshotService->remove();
        $this->reportProgress(100);
    }
}
