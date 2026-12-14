<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Schedule;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Tasks\Composite\Components\UpdateUserInfoTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Models\DailySchedule;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Models\HourlySchedule;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Models\MinuteSchedule;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Models\MonthlySchedule;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Models\Schedule;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Stats\Task\SaveReceiverStatsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Utility\Tasks\TaskCleanupTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Interfaces\RepositoryInterface;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\RepositoryRegistry;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Schedule\Contracts\ScheduleService as ScheduleServiceInterface;

/**
 * Class ScheduleService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class ScheduleService implements ScheduleServiceInterface
{
    /**
     * Register Schedules during auth process
     *
     * @throws RepositoryNotRegisteredException
     */
    public function registerSchedules(): void
    {
        $this->registerSchedulesV300();
        $this->registerSchedulesV320();
    }

    /**
     * @throws RepositoryNotRegisteredException
     */
    public function registerSchedulesV300(): void
    {
        $this->registerUpdateUserSchedule();

        $this->registerTaskCleanup('ScheduleCheckTask', self::SCHEDULE_TYPE_MINUTE);
        $this->registerTaskCleanup('ReceiverSyncTask', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('DeactivateReceiverTask', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('SubscribeReceiverTask', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('UnsubscribeReceiverTask', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('OrderSyncTask', self::SCHEDULE_TYPE_HOURLY);
        $this->registerTaskCleanup('ConnectTask', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('UpdateSyncSettingsTask', self::SCHEDULE_TYPE_MONTHLY);
    }

    /**
     * @throws RepositoryNotRegisteredException
     */
    public function registerSchedulesV320(): void
    {
        //bugfix from version 3.0.0
        $this->registerTaskCleanup('ReceiverCreatedHandler', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('ReceiverUpdatedHandler', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('ReceiverSubscribedHandler', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('ReceiverUnsubscribedHandler', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('TaskCleanupTask', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('UpdateUserInfoTask', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('CreateSegmentsTask', self::SCHEDULE_TYPE_DAILY);

        // bugfix from version 3.1.0
        $this->registerSaveReceiverStatsSchedule();
        $this->registerTaskCleanup('SendDoubleOptInEmailsTask', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('SaveReceiverStatsTask', self::SCHEDULE_TYPE_DAILY);
        $this->registerTaskCleanup('CacheFormsTask', self::SCHEDULE_TYPE_DAILY);

        // for version 3.2.0
        $this->registerTaskCleanup('CreateCartAutomationTask', self::SCHEDULE_TYPE_HOURLY);
        $this->registerTaskCleanup('TriggerCartAutomationTask', self::SCHEDULE_TYPE_HOURLY);
    }

    /**
     * @throws RepositoryNotRegisteredException
     */
    private function registerUpdateUserSchedule(): void
    {
        $task = new UpdateUserInfoTask();
        $queueName = $this->getConfigService()->getDefaultQueueName();
        $schedule = new DailySchedule($task, $queueName);
        $schedule->setHour(2);
        $schedule->setMinute(15);
        $schedule->setRecurring(true);
        $schedule->setNextSchedule();

        $this->getScheduleRepo()->save($schedule);
    }

    /**
     * @throws RepositoryNotRegisteredException
     */
    private function registerSaveReceiverStatsSchedule(): void
    {
        $task = new SaveReceiverStatsTask();
        $queueName = $this->getConfigService()->getDefaultQueueName();
        $schedule = new DailySchedule($task, $queueName);
        $schedule->setNextSchedule();
        $this->getScheduleRepo()->save($schedule);
    }

    /**
     * @param string $taskType
     * @param string $scheduleType
     *
     * @throws RepositoryNotRegisteredException
     */
    protected function registerTaskCleanup(string $taskType, string $scheduleType): void
    {
        $task = new TaskCleanupTask($taskType, [QueueItem::COMPLETED]);
        $queueName = $this->getConfigService()->getDefaultQueueName();

        $schedule = null;

        switch ($scheduleType) {
            case self::SCHEDULE_TYPE_MINUTE:
                $schedule = new MinuteSchedule($task, $queueName);
                $schedule->setInterval(5);
                $schedule->setRecurring(true);
                $schedule->setNextSchedule();
                break;
            case self::SCHEDULE_TYPE_HOURLY:
                $schedule = new HourlySchedule($task, $queueName);
                $schedule->setRecurring(true);
                $schedule->setNextSchedule();
                break;
            case self::SCHEDULE_TYPE_DAILY:
                $schedule = new DailySchedule($task, $queueName);
                $schedule->setRecurring(true);
                $schedule->setNextSchedule();
                break;
            case self::SCHEDULE_TYPE_MONTHLY:
                $schedule = new MonthlySchedule($task, $queueName);
                $schedule->setRecurring(true);
                $schedule->setNextSchedule();
                break;
        }

        if (!$schedule) {
            return;
        }

        $this->getScheduleRepo()->save($schedule);
    }

    /**
     * Gets Configuration service.
     *
     * @return ConfigService Service instance.
     */
    private function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
    }

    /**
     * @return RepositoryInterface
     *
     * @throws RepositoryNotRegisteredException
     */
    private function getScheduleRepo(): RepositoryInterface
    {
        return RepositoryRegistry::getRepository(Schedule::getClassName());
    }
}
