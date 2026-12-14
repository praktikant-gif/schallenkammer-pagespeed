<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Data;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Contracts\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\InitService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Schedule\ScheduleService;
use CleverReach\CleverReachIntegration\Setup\Patch\AbstractPatch;
use Exception;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Zend_Db_Exception;

class Version320 extends AbstractPatch implements DataPatchInterface
{
    /**
     * @var ScheduleService
     */
    private $scheduleService;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param InitService $initService
     * @param ScheduleService $scheduleService
     */
    public function __construct(ModuleDataSetupInterface $moduleDataSetup, InitService $initService, ScheduleService $scheduleService)
    {
        parent::__construct($moduleDataSetup, $initService);
        $this->scheduleService = $scheduleService;
    }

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
     * @return $this|Version320|void
     *
     * @throws Zend_Db_Exception
     */
    public function apply()
    {
        $this->moduleDataSetup->getConnection()->startSetup();
        try {
            $this->databaseHandler->createAutomationEntityTable();

            if ($this->isUserAuthenticated()) {
                $this->scheduleService->registerSchedulesV320();
            }
        } catch (RepositoryNotRegisteredException $e) {
            Logger::logError('Failed to update plugin to version 3.2.0 because: ' . $e->getMessage());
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
        return '3.2.0';
    }

    /**
     * Checks if user completed registration.
     *
     * @return bool
     */
    protected function isUserAuthenticated(): bool
    {
        try {
            $this->getAuthService()->getAuthInfo();
        } catch (Exception $e) {
            Logger::logInfo($e->getMessage());
            return false;
        }

        return true;
    }

    /**
     * @return AuthorizationService
     */
    private function getAuthService(): AuthorizationService
    {
        /** @var AuthorizationService $authorizationService */
        $authorizationService = ServiceRegister::getService(AuthorizationService::CLASS_NAME);

        return $authorizationService;
    }
}
