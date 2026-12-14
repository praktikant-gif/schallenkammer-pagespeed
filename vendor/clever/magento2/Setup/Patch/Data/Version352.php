<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Data;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Tasks\RegisterGroupEventsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService as BaseQueueService;
use CleverReach\CleverReachIntegration\Setup\Patch\AbstractPatch;
use Exception;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class Version352 extends AbstractPatch implements DataPatchInterface
{
    private const VERSION = '3.5.3';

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
     * @return Version352
     */
    public function apply(): Version352
    {
        $this->moduleDataSetup->getConnection()->startSetup();
        try {
            $this->getQueueService()->enqueue(
                $this->getConfigService()->getDefaultQueueName(),
                new RegisterGroupEventsTask()
            );
        } catch (Exception $e) {
            Logger::logError("Failed to update plugin to version " . self::VERSION . " because: " . $e->getMessage());

            return $this;
        }

        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    /**
     * @return string
     */
    public static function getVersion(): string
    {
        return self::VERSION;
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
        /** @var Configuration $configurationService */
        $configurationService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configurationService;
    }
}
