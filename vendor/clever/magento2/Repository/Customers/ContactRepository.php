<?php

namespace CleverReach\CleverReachIntegration\Repository\Customers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use DateTime;
use Magento\Customer\Model\Address;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\ResourceModel\Customer\Collection;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory as CustomerCollectionFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Newsletter\Model\ResourceModel\Subscriber\Collection as NewsletterContactCollection;
use Magento\Newsletter\Model\ResourceModel\Subscriber\CollectionFactory as NewsletterCollectionFactory;
use Magento\Newsletter\Model\Subscriber;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;
use RuntimeException;
use Zend_Db_Expr;

class ContactRepository implements ReceiverRepository
{
    /**
     * @var CustomerCollectionFactory $customerFactory
     */
    private $customerFactory;

    /**
     * @var NewsletterCollectionFactory $subscriberCollectionFactory
     */
    private $subscriberCollectionFactory;

    /**
     * @var StoreFactory $storeFactory
     */
    private $storeFactory;
    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * ContactRepository constructor.
     *
     * @param CustomerCollectionFactory $customerFactory
     * @param NewsletterCollectionFactory $subscriberCollectionFactory
     * @param StoreFactory $storeFactory
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        CustomerCollectionFactory $customerFactory,
        NewsletterCollectionFactory $subscriberCollectionFactory,
        StoreFactory $storeFactory,
        ResourceConnection $resourceConnection
    ) {
        $this->customerFactory = $customerFactory;
        $this->subscriberCollectionFactory = $subscriberCollectionFactory;
        $this->storeFactory = $storeFactory;
        $this->resourceConnection = $resourceConnection;
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        return $this->getContactsCollection()->getSize() + $this->getNewsletterContactCollection()->getSize();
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
        $sourceCustomer = $this->getContactsCollection()
            ->addAttributeToSelect('*')
            ->addFieldToFilter('email', $email)
            ->getFirstItem();

        if (!$sourceCustomer->isEmpty()) {
            /** @var Address $address */
            $address = $sourceCustomer->getDefaultBillingAddress();
            return $this->formatContact($sourceCustomer, $address);
        }

        /** @var  Subscriber $newsletterSub */
        $newsletterSub = $this->getNewsletterContactCollection()
            ->addFieldToFilter('subscriber_email', $email)
            ->getFirstItem();

        if (!$newsletterSub->isEmpty()) {
            return $this->formatNewsletterContact($newsletterSub);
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
        $sourceCustomers = $this->getContactsCollection()
            ->addAttributeToSelect('*')
            ->addFieldToFilter('email', $emails);

        $customers = [];
        foreach ($sourceCustomers as $sourceCustomer) {
            /** @var Address $address */
            $address = $sourceCustomer->getDefaultBillingAddress();
            $customers[] = $this->formatContact($sourceCustomer, $address);
        }

        $newsletterSub = $this->getNewsletterContactCollection()
            ->addFieldToFilter('subscriber_email', $emails);

        foreach ($newsletterSub as $item) {
            $customers[] = $this->formatNewsletterContact($item);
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
        $contacts = $this->getContactsCollection()
            ->addAttributeToSelect('email')
            ->getColumnValues('email');

        $newsletterContacts = $this->getNewsletterContactCollection()
            ->addFieldToSelect('subscriber_email', 'email')
            ->getColumnValues('email');

        return array_merge($contacts, $newsletterContacts);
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
    private function getContactsCollection(): Collection
    {
        $salesOrderTable = $this->resourceConnection->getTableName('sales_order');
        $newsletterTable = $this->resourceConnection->getTableName('newsletter_subscriber');
        $subQueryOrders = new Zend_Db_Expr("SELECT DISTINCT o.customer_email FROM `{$salesOrderTable}` o");
        $subQuerySubscribers = new Zend_Db_Expr("SELECT DISTINCT ns.subscriber_email
                                                                FROM `{$newsletterTable}` ns
                                                                WHERE ns.subscriber_status = " . Subscriber::STATUS_SUBSCRIBED);

        return $this->customerFactory->create()
            ->addFieldToFilter('email', ['nin' => $subQueryOrders])
            ->addFieldToFilter('email', ['nin' => $subQuerySubscribers]);
    }

    /**
     * @return NewsletterContactCollection
     */
    private function getNewsletterContactCollection(): NewsletterContactCollection
    {
        $salesOrderTable = $this->resourceConnection->getTableName('sales_order');
        $customerTable = $this->resourceConnection->getTableName('customer_entity');
        $subQueryOrders = new Zend_Db_Expr("SELECT DISTINCT o.customer_email FROM `{$salesOrderTable}` o");
        $subQueryCustomers = new Zend_Db_Expr("SELECT DISTINCT `c`.`email` FROM `{$customerTable}` `c`");

        return $this->subscriberCollectionFactory->create()
            ->addFieldToFilter('subscriber_status', ['neq' => Subscriber::STATUS_SUBSCRIBED])
            ->addFieldToFilter('subscriber_email', ['nin' => $subQueryOrders])
            ->addFieldToFilter('subscriber_email', ['nin' => $subQueryCustomers]);
    }

    /**
     * Formats contact for cleverreach
     *
     * @param Customer $sourceCustomer
     * @param Address|bool $address
     *
     * @return array<string, mixed>
     */
    private function formatContact(Customer $sourceCustomer, $address): array
    {
        $contact = [
            'isCustomer' => true,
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
            'customerNumber' => $sourceCustomer->getId(),
            'groupId' => $sourceCustomer->getGroupId()
        ];

        if ($address) {
            /** @var Address $formatAddress */
            $formatAddress = $address;
            $this->formatAddressParams($contact, $formatAddress);
        }

        return $contact;
    }

    /**
     * @param Subscriber $newsletterSub
     *
     * @return array<string, mixed>
     */
    private function formatNewsletterContact(Subscriber $newsletterSub): array
    {
        return [
            'isCustomer' => false,
            'email' => $newsletterSub->getEmail(),
            'activated' => DateTime::createFromFormat('Y-m-d H:i:s', $newsletterSub->getChangeStatusAt()) ?: null,
            'shop' => $newsletterSub->getStoreId(),
            'groupId' => null
        ];
    }

    /**
     * Formats address params for cleverreach
     *
     * @param array<string, mixed> $contact
     * @param Address $address
     */
    private function formatAddressParams(array &$contact, Address $address): void
    {
        $contact['street'] = $address->getStreetFull();
        $contact['zip'] = $address->getPostcode();
        $contact['city'] = $address->getCity();
        $contact['company'] = $address->getCompany();
        $contact['state'] = $address->getRegion();
        $contact['county'] = $address->getCountryId();
        $contact['phone'] = $address->getTelephone();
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
        return $this->getContactsCollection()
            ->addFieldToFilter('website_id', $websiteId)
            ->getColumnValues('email');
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
        $storeIds = $this->storeFactory->create()
            ->addFieldToFilter('group_id', $storeGroupId)
            ->getColumnValues('store_id');

        if (empty($storeIds)) {
            return [];
        }

        return $this->getContactsCollection()
            ->addFieldToFilter('store_id', $storeIds)
            ->getColumnValues('email');
    }

    /**
     * Gets users emails by storeId
     *
     * @param int $storeId
     *
     * @return mixed[]
     */
    public function getEmailsByStore(int $storeId): array
    {
        $contacts = $this->getContactsCollection()
            ->addFieldToFilter('store_id', $storeId)
            ->getColumnValues('email');

        $newsletterContacts = $this->getNewsletterContactCollection()
            ->addFieldToFilter('store_id', (string)$storeId)
            ->addFieldToSelect('subscriber_email', 'email')
            ->getColumnValues('email');

        return array_merge($contacts, $newsletterContacts);
    }

    /**
     * Gets emails by customer group
     *
     * @param mixed $customerGroupId
     *
     * @return mixed[]
     */
    public function getEmailsByCustomerGroup($customerGroupId): array
    {
        return $this->getContactsCollection()
            ->addFieldToFilter('group_id', $customerGroupId)
            ->getColumnValues('email');
    }

    /**
     * @param string $tableName
     *
     * @return string
     */
    protected function getTableNameWithPrefix(string $tableName): string
    {
        return $this->customerFactory->create()->getConnection()->getTableName($tableName);
    }
}
