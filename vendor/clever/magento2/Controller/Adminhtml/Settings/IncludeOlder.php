<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\Contracts\OrderService as BaseOrderService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Orders\OrderService;
use CleverReach\CleverReachIntegration\Tasks\OrdersBeforeDateSyncTask;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class IncludeOlder
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings
 */
class IncludeOlder extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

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
     * Dispatch request
     *
     * @return Json
     */
    public function execute(): Json
    {
        if (!$this->getOrderService()->canSynchronizeOrderItems()) {
            return $this->resultJsonFactory->create()->setData(['success' => false]);
        }

        try {
            if ($this->getOrderService()->areAllOrdersSynced()) {
                return $this->resultJsonFactory->create()->setData(['success' => false]);
            }

            $this->getConfigService()->setOrdersOlderThanOneYearIncluded();

            $this->getQueueService()->enqueue(
                $this->getConfigService()->getDefaultQueueName(),
                new OrdersBeforeDateSyncTask()
            );
        } catch (BaseException $e) {
            Logger::logError($e->getMessage(), 'Integration');
        }

        return $this->resultJsonFactory->create()->setData(['success' => true]);
    }

    /**
     * Retrieves order service.
     *
     * @return OrderService
     */
    protected function getOrderService(): OrderService
    {
        /** @var OrderService $orderService */
        $orderService = ServiceRegister::getService(BaseOrderService::CLASS_NAME);

        return $orderService;
    }

    /**
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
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
}
