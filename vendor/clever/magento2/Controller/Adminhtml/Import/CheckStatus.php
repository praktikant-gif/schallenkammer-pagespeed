<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Import;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\Components\FieldsSynchronization;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\Components\GroupSynchronization;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\Components\ReceiverSynchronization;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\InitialSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueItemDeserializationException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class CheckStatus
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Import
 */
class CheckStatus extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var  QueueService
     */
    private $queueService;

    /**
     * CheckStatus constructor.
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
     * Check status execution
     *
     * @return Json
     *
     * @throws QueueItemDeserializationException
     */
    public function execute(): Json
    {
        $syncTaskQueueItem = $this->getQueueService()->findLatestByType('InitialSyncTask');
        if ($syncTaskQueueItem === null || $syncTaskQueueItem->getStatus() === QueueItem::FAILED) {
            return $this->resultJsonFactory->create()->setData([
                'status' => QueueItem::FAILED,
            ]);
        }

        /** @var InitialSyncTask $initialSyncTask */
        $initialSyncTask = $syncTaskQueueItem->getTask();
        $initialSyncTaskProgress = $initialSyncTask->getProgressByTask();

        return $this->resultJsonFactory->create()->setData([
            'status'       => $syncTaskQueueItem->getStatus(),
            'taskStatuses' => [
                'subscriberlist' => [
                    'status'   => $this->getStatus($initialSyncTaskProgress[GroupSynchronization::CLASS_NAME]),
                    'progress' => $initialSyncTaskProgress[GroupSynchronization::CLASS_NAME],
                ],
                'add_fields'     => [
                    'status'   => $this->getStatus($initialSyncTaskProgress[FieldsSynchronization::CLASS_NAME]),
                    'progress' => $initialSyncTaskProgress[FieldsSynchronization::CLASS_NAME],
                ],
                'recipient_sync' => [
                    'status'   => $this->getStatus($initialSyncTaskProgress[ReceiverSynchronization::CLASS_NAME]),
                    'progress' => $initialSyncTaskProgress[ReceiverSynchronization::CLASS_NAME],
                ],
            ],
        ]);
    }

    /**
     * Returns queue item status
     *
     * @param mixed $progress
     *
     * @return string
     */
    private function getStatus($progress): string
    {
        $status = QueueItem::QUEUED;
        if (0 < $progress && $progress < 100) {
            $status = QueueItem::IN_PROGRESS;
        } elseif ($progress >= 100) {
            $status = QueueItem::COMPLETED;
        }

        return $status;
    }

    /**
     * @return QueueService
     */
    private function getQueueService(): QueueService
    {
        if ($this->queueService === null) {
            /** @var QueueService $queueService */
            $queueService = ServiceRegister::getService(QueueService::CLASS_NAME);
            $this->queueService = $queueService;
        }

        return $this->queueService;
    }
}
