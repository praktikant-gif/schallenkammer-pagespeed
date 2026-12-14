<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SecondarySynchronization\Tasks\Composite\SecondarySyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService as BaseQueueService;
use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class ReforceSync
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings
 */
class ReforceSync extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var QueueService
     */
    private $queueService;

    /**
     * Retry constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(Context $context, JsonFactory $resultJsonFactory)
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
    }

    /**
     * @return Json
     */
    public function execute(): Json
    {
        try {
            if ($this->isSecondarySyncTaskRunning()) {
                return $this->resultJsonFactory->create()->setData(['success' => true]);
            }

            $this->getQueueService()->enqueue(
                $this->getConfigService()->getDefaultQueueName(),
                new SecondarySyncTask()
            );

            return $this->resultJsonFactory->create()->setData(['success' => true]);
        } catch (Exception $e) {
            Logger::logError($e->getMessage(), 'Integration');
            return $this->resultJsonFactory->create()->setData(['success' => false]);
        }
    }

    /**
     * @return bool
     */
    private function isSecondarySyncTaskRunning(): bool
    {
        /** @var QueueItem $secondarySyncTask */
        $secondarySyncTask = $this->getQueueService()->findLatestByType('SecondarySyncTask');

        return $secondarySyncTask &&
            in_array(
                $secondarySyncTask->getStatus(),
                [QueueItem::CREATED, QueueItem::QUEUED, QueueItem::IN_PROGRESS],
                true
            );
    }

    /**
     * @return QueueService
     */
    private function getQueueService(): QueueService
    {
        if ($this->queueService === null) {
            /** @var QueueService $queueService */
            $queueService = ServiceRegister::getService(BaseQueueService::CLASS_NAME);
            $this->queueService = $queueService;
        }

        return $this->queueService;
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
