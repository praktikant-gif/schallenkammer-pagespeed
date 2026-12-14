<?php

namespace CleverReach\CleverReachIntegration\Repository\Customers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\Repository\Orders\OrderItemRepository;
use DateTime;
use Magento\Customer\Model\Address;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\ResourceModel\Customer\Collection;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory as CustomerCollectionFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\ResourceModel\Order\Collection as OrderCollection;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;
use RuntimeException;
use Zend_Db_Expr;

/**
 * Class BuyerRepository
 *
 * @package CleverReach\CleverReachIntegration\Repository\Customers
 */
class BuyerRepository implements ReceiverRepository
{
    /**
     * @var CustomerCollectionFactory $customerFactory
     */
    private $customerFactory;

    /**
     * @var OrderItemRepository $orderItemRepository
     */
    private $orderItemRepository;

    /**
     * @var StoreFactory $storeFactory
     */
    private $storeFactory;
    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * BuyerRepository constructor.
     *
     * @param CustomerCollectionFactory $customerFactory
     * @param OrderItemRepository $orderItemRepository
     * @param StoreFactory $storeFactory
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        CustomerCollectionFactory $customerFactory,
        OrderItemRepository $orderItemRepository,
        StoreFactory $storeFactory,
        ResourceConnection $resourceConnection
    ) {
        $this->customerFactory = $customerFactory;
        $this->orderItemRepository = $orderItemRepository;
        $this->storeFactory = $storeFactory;
        $this->resourceConnection = $resourceConnection;
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        $buyersCount = $this->getBuyersCollection()->getSize();

        $guestBuyersCount = $this->orderItemRepository->getGuestBuyersCount();

        return $buyersCount + $guestBuyersCount;
    }

    /**
     * @param string $email
     * @param bool $includeAllOrders
     *
     * @return mixed[]|null
     *
     * @throws LocalizedException
     */
    public function getByEmail(string $email, bool $includeAllOrders): ?array
    {
        /** @var Customer $sourceCustomer */
        $sourceCustomer = $this->getBuyersCollection()
            ->addAttributeToSelect('*')
            ->addFieldToFilter('email', $email)
            ->getFirstItem();

        if (!$sourceCustomer->isEmpty()) {
            /** @var Address $address */
            $address = $sourceCustomer->getDefaultBillingAddress();
            return $this->formatBuyer($sourceCustomer, $address);
        }

        /** @var Order $guestBuyer */
        $guestBuyer = $this->orderItemRepository->getGuestBuyerByEmail($email);

        if (!$guestBuyer->isEmpty()) {
            $address = $guestBuyer->getShippingAddress();
            return $this->formatGuestBuyer($guestBuyer, $address);
        }

        return null;
    }

    /**
     * @param string[]|null $emails
     * @param bool $includeAllOrders
     *
     * @return mixed[]
     *
     * @throws LocalizedException
     */
    public function getByEmails($emails, bool $includeAllOrders): array
    {
        /** @var Customer[] $sourceCustomers */
        $sourceCustomers = $this->getBuyersCollection()
            ->addAttributeToSelect('*')
            ->addFieldToFilter('email', $emails);

        $customers = [];
        foreach ($sourceCustomers as $sourceCustomer) {
            $address = $sourceCustomer->getDefaultBillingAddress();
            $customers[] = $this->formatBuyer($sourceCustomer, $address);
        }

        /** @var Order[] $guestBuyers */
        $guestBuyers = $this->orderItemRepository->getGuestBuyerByEmails($emails);

        foreach ($guestBuyers as $buyer) {
            /** @var Order\Address $address */
            $address = $buyer->getShippingAddress();
            $customers[] = $this->formatGuestBuyer($buyer, $address);
        }

        return $customers;
    }

    /**
     * @return mixed[]
     *
     * @throws LocalizedException
     */
    public function getEmails(): array
    {
        $buyerEmails = $this->getBuyersCollection()
            ->addAttributeToSelect('email')
            ->getColumnValues('email');
        $guestBuyerEmails = $this->orderItemRepository->getGuestBuyerEmails();

        return array_merge($buyerEmails, $guestBuyerEmails);
    }

    /**
     * @inheritDoc
     */
    public function update(Receiver $receiver): void
    {
        throw new RuntimeException('Not implemented.');
    }

    /**
     * @inheritDoc
     */
    public function create(Receiver $receiver, int $storeId): void
    {
        throw new RuntimeException('Not implemented.');
    }

    /**
     * @inheritDoc
     */
    public function delete(string $email): void
    {
        throw new RuntimeException('Not implemented.');
    }

    /**
     * @return Collection
     */
    private function getBuyersCollection(): Collection
    {
        $tableName = $this->resourceConnection->getTableName('sales_order');
        $subQuery = new Zend_Db_Expr("SELECT DISTINCT o.customer_email FROM `{$tableName}` o");

        return $this->customerFactory->create()
            ->groupByEmail()
            ->addFieldToFilter('email', ['in' => $subQuery]);
    }

    /**
     * Format buyer for cleverreach
     *
     * @param Customer $sourceCustomer
     * @param Address $address
     *
     * @return array<string, mixed>
     */
    private function formatBuyer(Customer $sourceCustomer, $address): array
    {
        $buyer = [
            'isGuest' => false,
            'email' => $sourceCustomer->getEmail(),
            'activated' => (new DateTime())->setTimestamp($sourceCustomer->getCreatedAtTimestamp()),
            'registered' => (new DateTime())->setTimestamp($sourceCustomer->getCreatedAtTimestamp()),
            // @phpstan-ignore-next-line
            'salutation' => $sourceCustomer->getPrefix(),
            // @phpstan-ignore-next-line
            'firstName' => $sourceCustomer->getFirstname(),
            // @phpstan-ignore-next-line
            'lastName' => $sourceCustomer->getLastname(),
            // @phpstan-ignore-next-line
            'birthday' => $sourceCustomer->getDob(),
            'shop' => $sourceCustomer->getStoreId(),
            'groupId' => $sourceCustomer->getGroupId(),
            'customerNumber' => $sourceCustomer->getId()
        ];

        $orders = $this->orderItemRepository->getOrdersByEmail($sourceCustomer->getEmail(), true);
        if ($orders) {
            $this->attachOrderParams($buyer, $orders);
        }

        if ($address) {
            /** @var Address $formatAddress */
            $formatAddress = $address;
            $this->formatAddressParams($buyer, $formatAddress);
        }

        return $buyer;
    }

    /**
     * Formats guest buyer for cleverreach
     *
     * @param Order $order
     * @param Order\Address|bool $address
     *
     * @return array<string, mixed>
     */
    private function formatGuestBuyer(Order $order, $address): array
    {
        $buyer = [
            'isGuest' => true,
            'email' => $order->getCustomerEmail(),
            'activated' => DateTime::createFromFormat('Y-m-d H:i:s', $order->getCreatedAt()) ?: null,
            'salutation' => $order->getCustomerPrefix(),
            'firstName' => $order->getCustomerFirstname(),
            'lastName' => $order->getCustomerLastname(),
            'birthday' => $order->getCustomerDob(),
            'shop' => $order->getStoreId(),
            'groupId' => $order->getCustomerGroupId(),
        ];

        $orders = $this->orderItemRepository->getOrdersByEmail($order->getCustomerEmail(), true);
        if ($orders) {
            $this->attachOrderParams($buyer, $orders);
        }

        if ($address) {
            /** @var Address $formatAddress */
            $formatAddress = $address;
            $this->formatAddressParams($buyer, $formatAddress);
        }

        return $buyer;
    }

    /**
     * Formats address for cleverreach
     *
     * @param array<string, mixed> $buyer
     * @param Address | Order\Address $address
     */
    private function formatAddressParams(array &$buyer, $address): void
    {
        if ($address instanceof Address) {
            $buyer['street'] = $address->getStreetFull();
        } elseif ($address instanceof Order\Address) {
            $buyer['street'] = $address->getStreet()[0];
        }
        $buyer['zip'] = $address->getPostcode();
        $buyer['city'] = $address->getCity();
        $buyer['company'] = $address->getCompany();
        $buyer['state'] = $address->getRegion();
        $buyer['county'] = $address->getCountryId();
        $buyer['phone'] = $address->getTelephone();
    }

    /**
     * Formats order for cleverreach
     *
     * @param array<string, mixed> $buyer
     * @param OrderCollection $orders
     *
     * @return void
     */
    private function attachOrderParams(array &$buyer, OrderCollection $orders): void
    {
        $buyer['lastOrderDate'] = $orders->getFirstItem()->getData('created_at');
        $buyer['orderCount'] = $orders->getTotalCount();
        $buyer['totalSpent'] = 0;

        /** @var Order $order */
        foreach ($orders as $order) {
            $buyer['totalSpent'] += $order->getGrandTotal();
        }
    }

    /**
     * Gets users emails by websiteId
     *
     * @param mixed $websiteId
     *
     * @return mixed[]
     */
    public function getEmailsByWebsite($websiteId): array
    {
        return $this->getBuyersCollection()
            ->addFieldToFilter('website_id', $websiteId)
            ->getColumnValues('email');
    }

    /**
     * Gets users emails by store group id
     *
     * @param mixed $storeGroupId
     *
     * @return mixed[]
     */
    public function getEmailsByStoreGroup($storeGroupId): array
    {
        $storeIds = $this->storeFactory->create()->addFieldToFilter('group_id', $storeGroupId)->getColumnValues('store_id');

        if (empty($storeIds)) {
            return [];
        }

        return $this->getBuyersCollection()
            ->addFieldToFilter('store_id', $storeIds)
            ->getColumnValues('email');
    }

    /**
     * Gets users emails by store id
     *
     * @param int $storeId
     *
     * @return mixed[]
     */
    public function getEmailsByStore(int $storeId): array
    {
        return $this->getBuyersCollection()
            ->addFieldToFilter('store_id', $storeId)
            ->getColumnValues('email');
    }

    /**
     * Gets users emails by customer group id
     *
     * @param mixed $customerGroupId
     *
     * @return mixed[]
     */
    public function getEmailsByCustomerGroup($customerGroupId): array
    {
        return $this->getBuyersCollection()
            ->addFieldToFilter('group_id', $customerGroupId)
            ->getColumnValues('email');
    }

    /**
     * Retrieves customer group id by customer
     *
     * @param int $customerId
     *
     * @return mixed[]
     */
    public function getCustomerGroupId(int $customerId): array
    {
        return $this->customerFactory->create()
            ->addFieldToFilter('entity_id', $customerId)
            ->getColumnValues('group_id');
    }
}
