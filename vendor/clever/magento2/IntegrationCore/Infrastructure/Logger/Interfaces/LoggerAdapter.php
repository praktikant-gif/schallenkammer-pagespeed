<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Interfaces;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\LogData;

/**
 * Interface LoggerAdapter.
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Interfaces
 */
interface LoggerAdapter
{
    /**
     * Log message in system
     *
     * @param LogData $data
     *
     * @return void
     */
    public function logMessage(LogData $data);
}
