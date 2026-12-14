<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Auth;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class CheckStatus
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Auth
 */
class CheckStatus extends Action
{
    private const IN_PROGRESS = 'in_progress';
    // @phpstan-ignore-next-line
    private const QUEUED = 'queued';
    private const FINISHED = 'finished';

    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * CheckStatus Controller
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
     */
    public function execute(): Json
    {
        $status = self::FINISHED;

        /**
         * @var QueueService $queueService
         */
        $queueService = ServiceRegister::getService(QueueService::CLASS_NAME);

        /**
         * @var QueueItem $queueItem
         */
        $queueItem = $queueService->findLatestByType('ConnectTask');

        if ($queueItem === null) {
            return $this->resultJsonFactory->create()->setData([
                'status' => QueueItem::QUEUED,
            ]);
        }

        $queueStatus = $queueItem->getStatus();
        if (!in_array($queueStatus, [QueueItem::FAILED, QueueItem::COMPLETED], true)) {
            $status = self::IN_PROGRESS;
        }

        return $this->resultJsonFactory->create()->setData([
            'status' => $status
        ]);
    }
}
