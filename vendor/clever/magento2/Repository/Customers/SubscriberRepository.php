<?php

namespace CleverReach\CleverReachIntegration\Repository\Customers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\Repository\Orders\OrderItemRepository;
use DateTime;
use Exception;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory as CustomerCollectionFactory;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Newsletter\Model\ResourceModel\Subscriber as ResourceSubscriber;
use Magento\Newsletter\Model\ResourceModel\Subscriber\Collection;
use Magento\Newsletter\Model\ResourceModel\Subscriber\CollectionFactory;
use Magento\Newsletter\Model\Subscriber;
use Magento\Newsletter\Model\SubscriberFactory;
use Magento\Sales\Model\Order;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;
use RuntimeException;

/**
 * Class SubscriberRepository
 *
 * @package CleverReach\CleverReachIntegration\Repository\Customers
 */
class SubscriberRepository implements ReceiverRepository
{
    /**
     * @var CollectionFactory $subscriberCollectionFactory
     */
    private $subscriberCollectionFactory;

    /**
     * @var SubscriberFactory $subscriberFactory
     */
    private $subscriberFactory;

    /**
     * @var ResourceSubscriber $subscriberResource
     */
    private $subscriberResource;

    /**
     * @var CustomerCollectionFactory $customerFactory
     */
    private $customerFactory;

    /**
     * @var StoreFactory $storeFactory
     */
    private $storeFactory;

    /**
     * @var OrderItemRepository $orderItemRepository
     */
    private $orderItemRepository;

    /**
     * SubscriberRepository constructor.
     *
     * @param CollectionFactory $subscriberCollectionFactory
     * @param SubscriberFactory $subscriberFactory
     * @param ResourceSubscriber $subscriberResource
     * @param CustomerCollectionFactory $customerFactory
     * @param OrderItemRepository $orderItemRepository
     * @param StoreFactory $storeFactory
     */
    public function __construct(
        CollectionFactory $subscriberCollectionFactory,
        SubscriberFactory $subscriberFactory,
        ResourceSubscriber $subscriberResource,
        CustomerCollectionFactory $customerFactory,
        OrderItemRepository $orderItemRepository,
        StoreFactory $storeFactory
    ) {
        $this->subscriberCollectionFactory = $subscriberCollectionFactory;
        $this->subscriberFactory = $subscriberFactory;
        $this->subscriberResource = $subscriberResource;
        $this->customerFactory = $customerFactory;
        $this->orderItemRepository = $orderItemRepository;
        $this->storeFactory = $storeFactory;
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        return $this->getSubscribersCollection()->getSize();
    }

    /**
     * @inheritDoc
     */
    public function getByEmail(string $email, bool $includeAllOrders): ?array
    {
        $customerTable = $this->subscriberResource->getTable('customer_entity');
        $addressTable = $this->subscriberResource->getTable('customer_address_entity');
        /** @var Subscriber $customer * */
        $customer = $this->getSubscribersCollection()
            ->join($customerTable, 'entity_id = customer_id')
            ->join($addressTable, "$addressTable.entity_id = $customerTable.default_billing")
            ->addFieldToFilter('subscriber_email', $email)
            ->getFirstItem();

        if (!$customer->isEmpty()) {
            return $this->formatSubscriber($customer);
        }

        /** @var Subscriber $subscriber * */
        $subscriber = $this->getSubscribersCollection()
            ->addFieldToFilter('subscriber_email', $email)
            ->getFirstItem();

        if (!$subscriber->isEmpty()) {
            return $this->formatSubscriber($subscriber);
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function getByEmails($emails, bool $includeAllOrders): array
    {
        $subscribers = [];

        /** @var Subscriber[] $customers * */
        $customers = $this->getSubscribersCollection()
            ->join('customer_entity', 'entity_id = customer_id')
            ->addFieldToFilter('subscriber_email', ['in' => $emails]);

        $customerEmails = [];
        foreach ($customers as $sourceSubscriber) {
            $subscribers[] = $this->formatSubscriber($sourceSubscriber);
            $customerEmails[] = $sourceSubscriber->getEmail();
        }

        $sourceSubscribers = $this->getSubscribersCollection()
            ->addFieldToFilter('subscriber_email', ['in' => $emails]);

        if (!empty($customerEmails)) {
            $sourceSubscribers->addFieldToFilter('subscriber_email', ['nin' => $customerEmails]);
        }

        /** @var Subscriber $sourceSubscriber * */
        foreach ($sourceSubscribers as $sourceSubscriber) {
            $subscribers[] = $this->formatSubscriber($sourceSubscriber);
        }

        return $subscribers;
    }

    /**
     * @inheritDoc
     */
    public function getEmails(): array
    {
        return $this->getSubscribersCollection()
            ->getColumnValues('subscriber_email');
    }

    /**
     * @inheritDoc
     *
     * @throws Exception
     */
    public function update(Receiver $receiver): void
    {
        /** @var Subscriber $subscriber * */
        $subscriber = $this->subscriberCollectionFactory->create()
            ->addFieldToFilter('subscriber_email', $receiver->getEmail())
            ->fetchItem();

        $subscriber->setStatus($receiver->isActive() ? Subscriber::STATUS_SUBSCRIBED : Subscriber::STATUS_UNSUBSCRIBED);

        $this->subscriberResource->save($subscriber);
    }

    /**
     * @inheritDoc
     * @throws AlreadyExistsException
     */
    public function create(Receiver $receiver, int $storeId): void
    {
        $subscriber = $this->subscriberFactory->create();

        $subscriber->setEmail($receiver->getEmail());
        $subscriber->setStoreId($storeId);
        $subscriber->setStatus((int)$receiver->isActive());
        $subscriber->setSubscriberStatus((int)$receiver->isActive());
        $subscriber->setChangeStatusAt((new DateTime())->format('Y-m-d H:i:s'));

        if (empty($subscriber->getCustomerId())) {
            $this->setCustomerId($subscriber);
        }

        $this->subscriberResource->save($subscriber);
    }

    /**
     * @param Subscriber $subscriber
     */
    private function setCustomerId(Subscriber $subscriber): void
    {
        $customer = $this->customerFactory->create()
            ->addFieldToFilter('email', $subscriber->getEmail())
            ->fetchItem();

        if (!empty($customer)) {
            $subscriber->setCustomerId($customer->getId());
        }
    }

    /**
     * @inheritDoc
     */
    public function delete(string $email): void
    {
        throw new RuntimeException('Not implemented.');
    }

    /**
     * Returns subscribers collection only of active subscribers
     *
     * @return Collection
     */
    private function getSubscribersCollection(): Collection
    {
        return $this->subscriberCollectionFactory->create()
            ->addFieldToFilter('subscriber_status', Subscriber::STATUS_SUBSCRIBED);
    }

    /**
     * Formats subscriber for cleverreach
     *
     * @param Subscriber $sourceSubscriber
     *
     * @return mixed[]
     */
    private function formatSubscriber(Subscriber $sourceSubscriber): array
    {
        $subscriber = [
            'id' => $sourceSubscriber->getCustomerId(),
            'email' => $sourceSubscriber->getEmail(),
            'activated' => $sourceSubscriber->getChangeStatusAt() ? DateTime::createFromFormat(
                'Y-m-d H:i:s',
                $sourceSubscriber->getChangeStatusAt()
            ) : null,
            'shop' => $sourceSubscriber->getStoreId(),
            // @phpstan-ignore-next-line
            'groupId' => $sourceSubscriber->getGroupId(),
            // @phpstan-ignore-next-line
            'salutation' => $sourceSubscriber->getPrefix(),
            // @phpstan-ignore-next-line
            'firstName' => $sourceSubscriber->getFirstname(),
            // @phpstan-ignore-next-line
            'lastName' => $sourceSubscriber->getLastname(),
            // @phpstan-ignore-next-line
            'birthday' => $sourceSubscriber->getDob(),
            'street' => $sourceSubscriber->getDataByKey('street'),
            'zip' => $sourceSubscriber->getDataByKey('postcode'),
            'state' => $sourceSubscriber->getDataByKey('region'),
            'city' => $sourceSubscriber->getDataByKey('city'),
            'county' => $sourceSubscriber->getDataByKey('country_id'),
            'company' => $sourceSubscriber->getDataByKey('company'),
            'phone' => $sourceSubscriber->getDataByKey('telephone'),
        ];

        $orders = $this->orderItemRepository->getOrdersByEmail($sourceSubscriber->getEmail(), true);
        if ($orders->getSize() > 0) {
            $subscriber['lastOrderDate'] = $orders->getFirstItem()->getData('created_at');
            $subscriber['orderCount'] = $orders->getTotalCount();
            $subscriber['totalSpent'] = 0;

            /** @var Order $order */
            foreach ($orders as $order) {
                $subscriber['totalSpent'] += $order->getGrandTotal();
            }
        } else {
            $subscriber['orderCount'] = 0;
        }

        return $subscriber;
    }

    /**
     * Gets users emails by websiteId
     *
     * @param mixed $websiteId
     *
     * @return string[]
     */
    public function getEmailsByWebsite($websiteId): array
    {
        $storeIds = $this->storeFactory->create()->addFieldToFilter('website_id', $websiteId)->getColumnValues(
            'store_id'
        );

        if (empty($storeIds)) {
            return [];
        }

        return $this->getSubscribersCollection()
            ->addFieldToFilter('store_id', $storeIds)
            ->getColumnValues('subscriber_email');
    }

    /**
     * Gets users emails by stores ids
     *
     * @param mixed $storeGroupId
     *
     * @return mixed[]
     */
    public function getEmailsByStoreGroup($storeGroupId): array
    {
        $storeIds = $this->storeFactory->create()->addFieldToFilter('group_id', $storeGroupId)->getColumnValues(
            'store_id'
        );

        if (empty($storeIds)) {
            return [];
        }

        return $this->getSubscribersCollection()
            ->addFieldToFilter('store_id', $storeIds)
            ->getColumnValues('subscriber_email');
    }

    /**
     * Gets users emails by store
     *
     * @param int $storeId
     *
     * @return mixed[]
     */
    public function getEmailsByStore(int $storeId): array
    {
        return $this->getSubscribersCollection()
            ->addFieldToFilter('store_id', (string)$storeId)
            ->getColumnValues('subscriber_email');
    }

    /**
     * Gets newsletter (subscribers and unsubscribes) by specific email.
     *
     * @param string $email
     *
     * @return mixed[]|null
     */
    public function getNewsletterByEmail(string $email): ?array
    {
        /** @var Subscriber $subscriber */
        $subscriber = $this->subscriberCollectionFactory->create()
            ->addFieldToFilter('subscriber_email', $email)
            ->getFirstItem();

        if (!$subscriber->isEmpty()) {
            return $this->formatSubscriber($subscriber);
        }

        return null;
    }

    /**
     * Gets subscriber by specific email.
     *
     * @param string $email
     *
     * @return mixed[]|null
     */
    public function getSubscriberByEmail(string $email): ?array
    {
        /** @var Subscriber $subscriber */
        $subscriber = $this->getSubscribersCollection()
            ->addFieldToFilter('subscriber_email', $email)
            ->getFirstItem();

        if (!$subscriber->isEmpty()) {
            return $this->formatSubscriber($subscriber);
        }

        return null;
    }
}
