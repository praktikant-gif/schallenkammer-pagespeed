<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\Steps;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Contracts\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Contracts\GroupService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\InitialSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\ConfigurationManager;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;
use CleverReach\CleverReachIntegration\Setup\Migration\Exceptions\FailedToExecuteMigrationStepException;
use CleverReach\CleverReachIntegration\Setup\Migration\MigrationInitialSync\MigrationInitialSyncTask;

/**
 * Class EnqueueInitialSyncTask
 *
 * @package CleverReach\CleverReachIntegration\Setup\Migration\Steps
 */
class EnqueueInitialSyncTask extends Step
{
    /**
     * Enqueues MigrationInitialSyncTask.
     *
     * @param DatabaseHandler $db
     *
     * @throws FailedToExecuteMigrationStepException
     */
    public function execute(DatabaseHandler $db): void
    {
        try {
            if ($this->getAuthService()->isOffline()) {
                ConfigurationManager::getInstance()->saveConfigValue('userMigrated', true);

                return;
            }

            if ($this->getGroupService()->getId() !== '') {
                $this->getQueueService()->enqueue(
                    $this->getConfigService()->getDefaultQueueName(),
                    new MigrationInitialSyncTask()
                );
            } else {
                $this->getQueueService()->enqueue(
                    $this->getConfigService()->getDefaultQueueName(),
                    new InitialSyncTask()
                );
            }
        } catch (BaseException $e) {
            throw new FailedToExecuteMigrationStepException(
                'Failed to execute EnqueueInitialSyncTask step because: ' . $e->getMessage()
            );
        }
    }

    /**
     * @return AuthorizationService
     */
    private function getAuthService(): AuthorizationService
    {
        /** @var AuthorizationService $authService */
        $authService =  ServiceRegister::getService(AuthorizationService::class);

        return $authService;
    }

    /**
     * @return GroupService
     */
    private function getGroupService(): GroupService
    {
        /** @var GroupService $groupService */
        $groupService = ServiceRegister::getService(GroupService::class);

        return $groupService;
    }

    /**
     * @return QueueService
     */
    private function getQueueService(): QueueService
    {
        /** @var QueueService $queueService */
        $queueService =  ServiceRegister::getService(QueueService::class);

        return $queueService;
    }

    /**
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::class);

        return $configService;
    }
}
