<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Data;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueStorageUnavailableException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService as BaseQueueService;
use CleverReach\CleverReachIntegration\Setup\Migration\MigrationFormsTask\MigrationFormsTask;
use CleverReach\CleverReachIntegration\Setup\Patch\AbstractPatch;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class Version310 extends AbstractPatch implements DataPatchInterface
{
    /**
     * @return array|string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @return array|string[]
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * @return $this|Version310|void
     *
     * @throws QueryFilterInvalidParamException
     */
    public function apply()
    {
        $this->moduleDataSetup->getConnection()->startSetup();
        try {
            $this->getQueueService()->enqueue(
                $this->getConfigService()->getDefaultQueueName(),
                new MigrationFormsTask()
            );
        } catch (QueueStorageUnavailableException $e) {
            Logger::logError('Failed to update plugin to version 3.1.0 because: ' . $e->getMessage());
            return;
        }
        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    /**
     * @return string
     */
    public static function getVersion(): string
    {
        return '3.1.0';
    }

    /**
     * @return QueueService
     */
    private function getQueueService(): QueueService
    {
        /** @var QueueService $queueService */
        $queueService = ServiceRegister::getService(BaseQueueService::CLASS_NAME);

        return $queueService;
    }

    /**
     * @return Configuration
     */
    private function getConfigService(): Configuration
    {
        /** @var Configuration $configuration */
        $configuration = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configuration;
    }
}
