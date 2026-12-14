<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Schedule\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException;

interface ScheduleService
{
    public const CLASS_NAME = __CLASS__;

    public const SCHEDULE_TYPE_MINUTE = 'minute';
    public const SCHEDULE_TYPE_HOURLY = 'hourly';
    public const SCHEDULE_TYPE_DAILY = 'daily';
    public const SCHEDULE_TYPE_MONTHLY = 'monthly';

    /**
     * Register Schedules during auth process
     *
     * @throws RepositoryNotRegisteredException
     */
    public function registerSchedules(): void;

    /**
     * Register schedule tasks for version 3.0.0
     *
     * @throws RepositoryNotRegisteredException
     */
    public function registerSchedulesV300(): void;

    /**
     * Register schedule tasks for version 3.2.0
     *
     * @throws RepositoryNotRegisteredException
     */
    public function registerSchedulesV320(): void;
}
