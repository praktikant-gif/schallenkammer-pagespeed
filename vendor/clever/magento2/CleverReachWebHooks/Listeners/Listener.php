<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\ConfigurationManager;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueStorageUnavailableException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Task;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;

/**
 * Class Listener
 *
 * @package CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners
 */
abstract class Listener
{
    /**
     * @param Task $task
     *
     * @throws QueueStorageUnavailableException
     * @throws QueryFilterInvalidParamException
     */
    protected static function enqueue(Task $task): void
    {
        $context = ConfigurationManager::getInstance()->getContext();
        $queueName = static::getConfigService()->getDefaultQueueName();

        static::getQueue()->enqueue($queueName, $task, $context);
    }

    /**
     * @return ConfigService
     */
    protected static function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
    }

    /**
     * @return QueueService
     */
    protected static function getQueue(): QueueService
    {
        /** @var QueueService $queueService */
        $queueService = ServiceRegister::getService(QueueService::CLASS_NAME);

        return $queueService;
    }
}
