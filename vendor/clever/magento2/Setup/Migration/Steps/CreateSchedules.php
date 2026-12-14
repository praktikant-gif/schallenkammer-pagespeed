<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\Steps;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Schedule\ScheduleService;
use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;
use CleverReach\CleverReachIntegration\Setup\Migration\Exceptions\FailedToExecuteMigrationStepException;

/**
 * Class CreateSchedules
 *
 * @package CleverReach\CleverReachIntegration\Setup\Migration\Steps
 */
class CreateSchedules extends Step
{
    /**
     * Create schedules.
     *
     * @param DatabaseHandler $db
     *
     * @throws FailedToExecuteMigrationStepException
     */
    public function execute(DatabaseHandler $db): void
    {
        try {
            $this->getScheduleService()->registerSchedulesV300();
        } catch (RepositoryNotRegisteredException $e) {
            throw new FailedToExecuteMigrationStepException(
                'Failed to execute CreateSchedules step because: ' . $e->getMessage()
            );
        }
    }

    /**
     * @return ScheduleService
     */
    private function getScheduleService(): ScheduleService
    {
        /** @var ScheduleService $scheduleService */
        $scheduleService = ServiceRegister::getService(ScheduleService::CLASS_NAME);

        return $scheduleService;
    }
}
