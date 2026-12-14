<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Contracts\BufferingEventsHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Handler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Serializer;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueStorageUnavailableException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService as BaseQueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Task;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use Magento\Framework\Event\ObserverInterface;

/**
 * Class BaseObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
abstract class BaseObserver implements ObserverInterface
{
    /**
     * @var ConfigService $configService
     */
    private $configService;

    /**
     * @param Task $task
     *
     * @throws QueryFilterInvalidParamException
     */
    protected function enqueueTask(Task $task): void
    {
        if (!$this->isInitialSyncTaskEnqueued()) {
            return;
        }

        try {
            /** @var QueueService $queueService */
            $queueService = ServiceRegister::getService(BaseQueueService::CLASS_NAME);
            $queueService->enqueue($this->getConfigService()->getDefaultQueueName(), $task);
        } catch (QueueStorageUnavailableException $ex) {
            $message = json_encode([
                'Message' => 'Failed to enqueue task ' . $task->getType(),
                'ExceptionMessage' => $ex->getMessage(),
                'ExceptionTrace' => $ex->getTraceAsString(),
                'ShopData' => Serializer::serialize($task)
            ]);
            Logger::logDebug($message ?: '', 'Integration');
        }
    }

    /**
     * @return Handler
     */
    protected function getEventHandler(): Handler
    {
        /** @var Handler $handler */
        $handler = ServiceRegister::getService(BufferingEventsHandler::class);

        return $handler;
    }

    /**
     * Returns config service
     *
     * @return ConfigService
     */
    protected function getConfigService(): ConfigService
    {
        if ($this->configService === null) {
            /** @var ConfigService $configService */
            $configService = ServiceRegister::getService(Configuration::CLASS_NAME);
            $this->configService = $configService;
        }

        return $this->configService;
    }

    /**
     * Returns whether initial sync task in enqueued.
     *
     * @return bool
     */
    private function isInitialSyncTaskEnqueued(): bool
    {
        /** @var QueueService $queueService */
        $queueService = ServiceRegister::getService(BaseQueueService::CLASS_NAME);
        $initialSyncTask = $queueService->findLatestByType('InitialSyncTask');

        return $initialSyncTask !== null && $initialSyncTask->getStatus() === QueueItem::COMPLETED;
    }
}
