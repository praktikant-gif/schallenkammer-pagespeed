<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Orders;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\DTO\OrderItem;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Contracts\SyncSettingsService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\Repository\Orders\OrderItemRepository;
use CleverReach\CleverReachIntegration\Repository\Orders\OrderItemRepositoryInterface;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Orders\Contracts\OrderService as OrderServiceInterface;
use Exception;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderRepository;
use Magento\Sales\Model\ResourceModel\Order\Collection as OrderCollection;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;
use Magento\Store\Model\Store;

/**
 * Class OrderService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Orders
 */
class OrderService implements OrderServiceInterface
{
    /**
     * @var OrderItemRepositoryInterface
     */
    private $orderItemsRepository;

    /**
     * @var OrderRepository
     */
    private $orderRepository;

    /**
     * @var StoreFactory $storeFactory
     */
    protected $storeFactory;

    /**
     * @var ConfigService
     */
    private $configService;

    /**
     * @var QueueService
     */
    private $queueService;

    /**
     * OrderService constructor.
     *
     * @param OrderRepository $orderRepository
     * @param OrderItemRepositoryInterface $itemRepository
     * @param StoreFactory $storeFactory
     */
    public function __construct(
        OrderRepository $orderRepository,
        OrderItemRepositoryInterface $itemRepository,
        StoreFactory $storeFactory
    ) {
        $this->orderItemsRepository = $itemRepository;
        $this->orderRepository = $orderRepository;
        $this->storeFactory = $storeFactory;
    }

    /**
     * Checks whether order items can be synced or not.
     *
     * @return bool Flag that indicates whether order items can be synced or not.
     */
    public function canSynchronizeOrderItems(): bool
    {
        /** @var SyncSettingsService $syncSettingsService */
        $syncSettingsService = ServiceRegister::getService(SyncSettingsService::class);
        $enabledServices = $syncSettingsService->getEnabledServices();

        foreach ($enabledServices as $enabledService) {
            if ($enabledService->getUuid() === 'buyer-service') {
                return true;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function getOrderItems($orderId): array
    {
        try {
            $result = $this->orderItemsRepository->getOrderItems($orderId);
        } catch (Exception $exception) {
            Logger::logError($exception->getMessage());
            $result = [];
        }

        return $result;
    }

    /**
     * Get list of order items for given customer email.
     *
     * @param string $email
     * @param bool $includeAllOrders
     *
     * @return OrderItem[]
     */
    public function getOrderItemsByCustomerEmail(string $email, bool $includeAllOrders): array
    {
        /** @var OrderItemRepository $orderItemRepository */
        $orderItemRepository = $this->orderItemsRepository;
        $orders = $orderItemRepository->getOrdersByEmail($email, $includeAllOrders);

        try {
            $result = $this->fetchOrderItems($orders);
        } catch (Exception $exception) {
            Logger::logError($exception->getMessage());
            $result = [];
        }

        return $result;
    }

    /**
     * Fetches order items based on orders
     *
     * @param $orders OrderCollection
     * @return OrderItem[]
     * @throws Exception
     */
    private function fetchOrderItems(OrderCollection $orders): array
    {
        $ordersCurrency = [];
        $orderIds = [];

        /** @var Order $order */
        foreach ($orders as $order) {
            $orderIds[] = $order->getId();
            $ordersCurrency[$order->getId()] = $order->getBaseCurrencyCode();
        }
        /** @var OrderItemRepository $orderItemRepository */
        $orderItemRepository = $this->orderItemsRepository;

        return $orderItemRepository->getOrderItemsByOrderIds($orderIds, $ordersCurrency);
    }

    /**
     * Provides order source that will be attached to receiver during export.
     *
     * @inheritDoc
     *
     * @return string
     */
    public function getOrderSource($orderId): string
    {
        try {
            $order = $this->orderRepository->get($orderId);

            /** @var Store $store */
            $store = $this->storeFactory->create()
                ->addFieldToFilter('store_id', $order->getStoreId())
                ->getFirstItem();

            $result = $store->getBaseUrl();
        } catch (Exception $e) {
            $result = null;
        }

        // REST API is a default value when store details are unknown.
        return $result ?: 'REST API';
    }


    /**
     * @return bool|null
     * @throws QueryFilterInvalidParamException
     */
    public function areAllOrdersSynced(): ?bool
    {
        return $this->getConfigService()->getOrdersOlderThanOneYearIncluded()
            && $this->getQueueService()->findLatestByType('OrdersBeforeDateSyncTask')
            && $this->getQueueService()->findLatestByType('OrdersBeforeDateSyncTask')->getStatus(
            ) === QueueItem::COMPLETED;
    }

    /**
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        if ($this->configService === null) {
            /** @var ConfigService $configService */
            $configService = ServiceRegister::getService(Configuration::CLASS_NAME);
            $this->configService = $configService;
        }

        return $this->configService;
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
