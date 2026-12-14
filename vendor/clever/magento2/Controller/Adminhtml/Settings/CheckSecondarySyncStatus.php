<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class CheckSecondarySyncStatus
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings
 */
class CheckSecondarySyncStatus extends Action
{
    /**
     * @var QueueService
     */
    private $queueService;

    /**
     * @var JsonFactory $resultJsonFactory
     */
    private $resultJsonFactory;

    /**
     * CheckSecondarySyncStatus constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(Context $context, JsonFactory $resultJsonFactory)
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
    }

    public function execute()
    {
        $status = $this->getSecondarySyncTaskStatus();
        return $this->resultJsonFactory->create()->setData(['status' => $status]);
    }

    /**
     * Returns secondary sync task status
     *
     * @return string
     */
    private function getSecondarySyncTaskStatus(): string
    {
        /** @var QueueItem $secondarySyncTask */
        $secondarySyncTask = $this->getQueueService()->findLatestByType('SecondarySyncTask');

        if ($secondarySyncTask) {
            return $secondarySyncTask->getStatus();
        }

        return QueueItem::COMPLETED;
    }

    /**
     * Returns queue service
     *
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
