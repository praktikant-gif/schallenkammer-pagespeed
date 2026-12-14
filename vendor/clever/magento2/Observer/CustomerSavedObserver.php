<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Events\Event as BufferEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\DeactivateReceiverTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Observer\Helper\CustomerGroupHelper;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory as CustomerCollectionFactory;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;

/**
 * Class CustomerSavedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class CustomerSavedObserver extends BaseObserver
{
    /** @var int */
    private static $oldCustomerGroupId;
    /** @var string */
    private static $beforeEmail;

    /** @var CustomerCollectionFactory $customerFactory */
    private $customerFactory;

    /**
     * @param CustomerCollectionFactory $customerFactory
     */
    public function __construct(CustomerCollectionFactory $customerFactory)
    {
        $this->customerFactory = $customerFactory;
    }

    /**
     * @param Observer $observer
     *
     * @throws QueryFilterInvalidParamException
     */
    public function execute(Observer $observer): void
    {
        /** @var Customer $customer */
        $customer = $observer->getEvent()->getData('customer');

        /** @var Event $event */
        $event = $observer->getData('event');


        if ($event->getName() === 'customer_save_before') {
            self::$beforeEmail = $this->getCurrentEmail($customer->getId());
            $this->saveActualCustomerGroup($customer->getId());
        } else {
            $this->deactivateOldIfNecessary($customer->getEmail());
            $this->syncCustomers($customer);
        }
    }

    /**
     * Deactivates old email if it has changed
     *
     * @param string $currentEmail
     *
     * @throws QueryFilterInvalidParamException
     */
    private function deactivateOldIfNecessary(string $currentEmail): void
    {
        if (self::$beforeEmail !== null && $currentEmail !== self::$beforeEmail) {
            $this->enqueueTask(new DeactivateReceiverTask(self::$beforeEmail));
        }
    }

    /**
     * Saves customer group id for next event
     *
     * @param null|int $customerId
     */
    private function saveActualCustomerGroup(?int $customerId): void
    {
        // this has to be done because both event object and request object
        // contain new customerGroupId so we don't know if it has changed
        if ($customerId) {
            self::$oldCustomerGroupId = CustomerGroupHelper::getActualGroupId($customerId);
        }
    }

    /**
     * Syncs customer with celeverreach
     *
     * @param Customer $customer
     *
     * @throws QueryFilterInvalidParamException
     */
    private function syncCustomers(Customer $customer): void
    {
        $tags = $this->getTagForDelete($customer->getGroupId());

        Logger::logInfo('Customer update event detected. Customer email: ' . $customer->getEmail(), 'Integration');
        $this->getEventHandler()->handle(BufferEvent::buyerUpdated($customer->getEmail(), $tags));
    }

    /**
     * Returns tags for delete\
     *
     * @param int $newGroupId
     *
     * @return Tag[]
     */
    private function getTagForDelete(int $newGroupId): array
    {
        $tags = [CustomerGroupHelper::getTag(0)];
        if (self::$oldCustomerGroupId !== null && $newGroupId !== self::$oldCustomerGroupId) {
            $tags[] = CustomerGroupHelper::getTag(self::$oldCustomerGroupId);
        }

        return $tags;
    }

    /**
     * Returns current email for customer id
     *
     * @param mixed $customerId
     *
     * @return string|null
     */
    private function getCurrentEmail($customerId): ?string
    {
        if ($customerId) {
            [$email] = $this->customerFactory->create()
                ->addFieldToFilter('entity_id', $customerId)
                ->getColumnValues('email');

            return $email;
        }

        return null;
    }
}
