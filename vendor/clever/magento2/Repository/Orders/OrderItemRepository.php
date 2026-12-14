<?php

namespace CleverReach\CleverReachIntegration\Repository\Orders;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\DTO\Attribute\Attribute;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\DTO\Category\Category;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\DTO\OrderItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\Repository\CrMailingRepository;
use DateTime;
use Exception;
use Magento\Catalog\Model\Category as MagentoCategory;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item;
use Magento\Sales\Model\ResourceModel\Order\Collection as OrderCollection;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;
use Magento\Sales\Model\ResourceModel\Order\Item\Collection as OrderItemCollection;
use Magento\Sales\Model\ResourceModel\Order\Item\CollectionFactory as OrderItemCollectionFactory;
use Zend_Db_Expr;

/**
 * Class OrderItemRepository
 *
 * @package CleverReach\CleverReachIntegration\Repository\Orders
 */
class OrderItemRepository implements OrderItemRepositoryInterface
{
    /**
     * @var OrderCollectionFactory $orderFactory
     */
    private $orderFactory;

    /**
     * @var OrderItemCollectionFactory $orderItemFactory
     */
    private $orderItemFactory;

    /**
     * @var CategoryFactory $categoryFactory
     */
    private $categoryFactory;
    /**
     * @var ResourceConnection
     */
    private $resourceConnection;
    /**
     * @var CrMailingRepository
     */
    private $crMailingRepository;

    /**
     * OrderItemRepository constructor.
     *
     * @param OrderCollectionFactory $orderFactory
     * @param OrderItemCollectionFactory $orderItemFactory
     * @param CategoryFactory $categoryFactory
     * @param ResourceConnection $resourceConnection
     * @param CrMailingRepository $crMailingRepository
     */
    public function __construct(
        OrderCollectionFactory     $orderFactory,
        OrderItemCollectionFactory $orderItemFactory,
        CategoryFactory            $categoryFactory,
        ResourceConnection         $resourceConnection,
        CrMailingRepository        $crMailingRepository
    ) {
        $this->orderFactory = $orderFactory;
        $this->orderItemFactory = $orderItemFactory;
        $this->categoryFactory = $categoryFactory;
        $this->resourceConnection = $resourceConnection;
        $this->crMailingRepository = $crMailingRepository;
    }

    /**
     * @param mixed $orderId
     *
     * @return array|OrderItem[]
     *
     * @throws Exception
     */
    public function getOrderItems($orderId): array
    {
        /** @var Order $order */
        $order = $this->orderFactory->create()
            ->addFieldToFilter('entity_id', (string)$orderId)
            ->getFirstItem();

        /** @var Item[] $orderItems */
        $orderItems = $order->getAllVisibleItems();

        $orderItemsDto = [];
        // @phpstan-ignore-next-line
        $categories = $this->getCategoriesForOrderItems($orderItems);
        $crMailing = $this->crMailingRepository->getCrMailing($orderId);

        foreach ($orderItems as $item) {
            $orderItemsDto[] = $this->formatItem($item, $order->getBaseCurrencyCode(), $categories, $crMailing);
        }

        return $orderItemsDto;
    }

    /**
     * Formats order item.
     *
     * @param Item $item
     * @param mixed $currency
     * @param Category[] $categoriesDto
     * @param string $crMailing
     *
     * @return OrderItem
     *
     * @throws Exception
     */
    private function formatItem(Item $item, $currency, array $categoriesDto, string $crMailing = ''): OrderItem
    {
        $orderTime = new DateTime($item->getCreatedAt());
        $orderItem = null;

        $order = $item->getOrder();
        if (!empty($order)) {
            $orderItem = new OrderItem($order->getIncrementId(), $item->getSku(), $item->getName());

            $orderItem->setMailingId($crMailing);
            $orderItem->setStamp($orderTime->getTimestamp());
            $orderItem->setPrice($item->getPrice());
            $orderItem->setCurrency($currency);
            $orderItem->setQuantity((int)$item->getQtyOrdered());

            if (!$categoriesDto) {
                return $orderItem;
            }

            $product = $item->getProduct();

            if ($product && $product->getCustomAttribute('manufacturer') !== null) {
                /** @var string $attribute */
                $attribute = $product->getAttributeText('manufacturer');
                $orderItem->setVendor($attribute);
            }

            $itemCategories = [];

            if (!empty($product)) {
                foreach ($product->getCategoryIds() as $categoryId) {
                    $itemCategories[] = $categoriesDto[$categoryId];
                }
            }

            $orderItem->setCategories($itemCategories);

            $productOptions = $item->getProductOptions();
            if (array_key_exists('attributes_info', $productOptions)) {
                $attributesDto = [];
                $attributes = $productOptions['attributes_info'];
                foreach ($attributes as $attribute) {
                    $attributesDto[] = new Attribute($attribute['label'], $attribute['value']);
                }

                $orderItem->setAttributes($attributesDto);
            }
        }

        return $orderItem;
    }

    /**
     * Formats order item categories
     *
     * @param mixed[] $categoryIds
     *
     * @return Category[]
     */
    private function formatCategories(array $categoryIds): array
    {
        $formattedOrderItemCategories = [];
        try {
            $categories = $this->categoryFactory->create()
                ->addFieldToFilter('entity_id', $categoryIds)
                ->distinct(true)
                ->addAttributeToSelect('name')
                ->addAttributeToSelect('entity_id');

            /** @var MagentoCategory $category */
            foreach ($categories as $category) {
                $formattedOrderItemCategories[$category->getId()] = new Category($category->getName());
            }
        } catch (LocalizedException $e) {
            Logger::logInfo($e->getMessage(), 'integration');
        }

        return $formattedOrderItemCategories;
    }

    /**
     * Get list of orders for given customer email.
     *
     * @param string $email
     * @param bool $includeAllOrders
     *
     * @return OrderCollection
     */
    public function getOrdersByEmail(string $email, bool $includeAllOrders): OrderCollection
    {
        $date = (new DateTime())->modify('-1 years')->format('Y-m-d');

        $collection = $this->orderFactory->create()
            ->addAttributeToSelect('entity_id')
            ->addAttributeToSelect('customer_email')
            ->addAttributeToSelect('base_currency_code')
            ->addAttributeToSelect('created_at')
            ->addAttributeToSelect('increment_id')
            ->addAttributeToSelect('grand_total')
            ->addFieldToFilter('customer_email', $email)
            ->addOrder('created_at', 'DESC');

        if (!$includeAllOrders) {
            $collection = $collection
                ->addAttributeToFilter('created_at', ['gteq' => $date]);
        }

        return $collection;
    }

    /**
     * @param mixed[] $orderIds
     * @param mixed[] $ordersCurrencies
     *
     * @return OrderItem[]
     *
     * @throws Exception
     */
    public function getOrderItemsByOrderIds(array $orderIds, array $ordersCurrencies): array
    {
        if (empty($orderIds)) {
            return [];
        }

        $crMailings = [];

        $orderItems = $this->orderItemFactory->create()
            ->addFieldToFilter('order_id', $orderIds)
            ->addOrder('created_at', 'DESC');

        $orderItemDTOs = [];

        $categories = $this->getCategoriesForOrderItems($orderItems);
        foreach ($orderItems as $item) {
            if (!isset($crMailings[$item->getOrderId()])) {
                $crMailings[$item->getOrderId()] = $this->crMailingRepository->getCrMailing($item->getOrderId());
            }

            if (!$item->isDeleted() && !$item->getParentItemId()) {
                $orderItemDTOs[] = $this->formatItem(
                    $item,
                    $ordersCurrencies[$item->getOrderId()],
                    $categories,
                    $crMailings[$item->getOrderId()]
                );
            }
        }

        return $orderItemDTOs;
    }

    /**
     * @param Item[]|OrderItemCollection $items
     *
     * @return Category[]
     */
    private function getCategoriesForOrderItems($items): array
    {
        $categoriesIds = [];

        foreach ($items as $item) {
            if (!$item->isDeleted() && !$item->getParentItemId()) {
                try {
                    $product = $item->getProduct();

                    if ($product) {
                        $categoriesIds[] = $product->getCategoryIds();
                    }
                } catch (Exception $e) {
                    Logger::logWarning($e->getMessage(), 'integration');
                }
            }
        }

        $categoriesIds = array_merge([], ...$categoriesIds);

        return $categoriesIds !== [] ? $this->formatCategories($categoriesIds) : [];
    }

    /**
     * @return int
     */
    public function getGuestBuyersCount(): int
    {
        return $this->getGuestBuyerCollection()
            ->addFieldToSelect('customer_email')
            ->getSize();
    }


    /**
     * @param string $email
     *
     * @return mixed
     */
    public function getGuestBuyerByEmail(string $email)
    {
        /** @var mixed $item */
        $item = $this->getGuestBuyerCollection()
            ->addFieldToFilter('customer_email', $email)
            ->getLastItem();

        return $item;
    }

    /**
     * @param string[]|null $emails
     *
     * @return mixed
     */
    public function getGuestBuyerByEmails(?array $emails)
    {
        /** @var mixed $collection */
        $collection = $this->getGuestBuyerCollection()
            ->addFieldToFilter('customer_email', $emails);

        return $collection;
    }

    /**
     * @return mixed[]
     */
    public function getGuestBuyerEmails(): array
    {
        return $this->getGuestBuyerCollection()
            ->addAttributeToSelect('customer_email')
            ->getColumnValues('customer_email');
    }

    /**
     * @param mixed $quoteId
     *
     * @return bool
     */
    public function quoteHasOrder($quoteId): bool
    {
        return !$this->orderFactory->create()
            ->addFieldToFilter('quote_id', $quoteId)
            ->getFirstItem()
            ->isEmpty();
    }

    /**
     * @return OrderCollection
     */
    private function getGuestBuyerCollection(): OrderCollection
    {
        $customerTable = $this->resourceConnection->getTableName('customer_entity');
        $subQuery = new Zend_Db_Expr("SELECT DISTINCT ce.email FROM `{$customerTable}` ce");

        return $this->orderFactory->create()
            ->addFieldToFilter('customer_email', ['nin' => $subQuery])
            ->distinct(true)
            ->addOrder('created_at', 'ASC');
    }
}
