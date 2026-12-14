<?php

namespace CleverReach\CleverReachIntegration\ViewModel\Dashboard;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Dashboard\Contracts\DashboardService as BaseDashboardService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Dashboard\DashboardService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class InitialSync
 *
 * @package CleverReach\CleverReachIntegration\ViewModel\Dashboard
 */
class InitialSyncState implements ArgumentInterface
{
    /**
     * @var QueueItem $initialSyncTask
     */
    private $initialSyncTask;

    /**
     * @var DashboardService
     */
    private $dashboardService;

    /**
     * InitialSync constructor.
     */
    public function __construct()
    {
        $this->initialSyncTask = $this->getQueueService()->findLatestByType('InitialSyncTask');
    }

    /**
     * @return bool
     */
    public function isInitialSyncInProgress(): bool
    {
        if (!$this->initialSyncTask) {
            return false;
        }

        return in_array(
            $this->initialSyncTask->getStatus(),
            [QueueItem::CREATED, QueueItem::QUEUED, QueueItem::IN_PROGRESS],
            true
        );
    }

    /**
     * @return string
     */
    public function getSyncTaskTitle(): string
    {
        if (!$this->isInitialSyncInProgress()) {
            return '';
        }

        return sprintf(
            __('Import recipients from %s to CleverReach®'),
            $this->getConfigService()->getIntegrationName()
        );
    }


    /**
     * @return bool
     */
    public function isInitialSyncFailed(): bool
    {
        if (!$this->initialSyncTask) {
            return false;
        }

        return $this->initialSyncTask->getStatus() === QueueItem::FAILED;
    }

    /**
     * @return string
     */
    public function getFailureDescription(): string
    {
        if (!$this->isInitialSyncFailed()) {
            return '';
        }

        return $this->initialSyncTask->getFailureDescription();
    }

    /**
     * @return bool
     */
    public function shouldDisplayImportStats(): bool
    {
        try {
            if ($this->shouldDisplayStatistics() && !$this->getDashboardService()->isSyncStatisticsDisplayed()) {
                $this->getDashboardService()->setSyncStatisticsDisplayed(true);
                return true;
            }
            return false;
        } catch (QueryFilterInvalidParamException $e) {
            Logger::logError($e->getMessage(), 'Integration');
            return false;
        }
    }

    /**
     * @return bool
     */
    public function shouldDisplayStatistics(): bool
    {
        if (!$this->initialSyncTask) {
            return false;
        }

        return $this->initialSyncTask->getStatus() === QueueItem::COMPLETED;
    }

    /**
     * Returns queue service
     *
     * @return QueueService
     */
    private function getQueueService(): QueueService
    {
        /** @var QueueService $queueService */
        $queueService = ServiceRegister::getService(QueueService::CLASS_NAME);

        return $queueService;
    }

    /**
     * Returns Config Service
     *
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
    }

    /**
     * Returns dashboard service
     *
     * @return DashboardService
     */
    private function getDashboardService(): DashboardService
    {
        if ($this->dashboardService === null) {
            /** @var DashboardService $dashboardService */
            $dashboardService = ServiceRegister::getService(BaseDashboardService::CLASS_NAME);
            $this->dashboardService = $dashboardService;
        }

        return $this->dashboardService;
    }
}
