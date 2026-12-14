<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Special\Contact;
use CleverReach\CleverReachIntegration\Repository\Customers\ContactRepository;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\TagService;
use Exception;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;

/**
 * Class ContactService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers
 */
class ContactService extends BaseReceiverService
{
    public const CLASS_NAME = __CLASS__;

    /**
     * ContactService constructor.
     *
     * @param ContactRepository $contactRepository
     * @param StoreFactory $storeFactory
     */
    public function __construct(ContactRepository $contactRepository, StoreFactory $storeFactory)
    {
        $this->receiverRepository = $contactRepository;
        $this->storeFactory = $storeFactory;
    }

    /**
     * @inheritDoc
     */
    public function getEmailsByWebsite($websiteId): array
    {
        /** @var ContactRepository $contractRepository */
        $contractRepository = $this->receiverRepository;

        return $contractRepository->getEmailsByWebsite($websiteId);
    }

    /**
     * @inheritDoc
     */
    public function getEmailsByStoreGroup($storeGroupId): array
    {
        /** @var ContactRepository $contractRepository */
        $contractRepository = $this->receiverRepository;

        return $contractRepository->getEmailsByStoreGroup($storeGroupId);
    }

    /**
     * @inheritDoc
     */
    public function getEmailsByStore(int $storeId): array
    {
        /** @var ContactRepository $contractRepository */
        $contractRepository = $this->receiverRepository;

        return $contractRepository->getEmailsByStore($storeId);
    }

    /**
     * Returns recipients emails by customer group
     *
     * @param mixed $customerGroupId
     *
     * @return mixed[]
     */
    public function getEmailsByCustomerGroup($customerGroupId): array
    {
        /** @var ContactRepository $contractRepository */
        $contractRepository = $this->receiverRepository;

        return $contractRepository->getEmailsByCustomerGroup($customerGroupId);
    }

    /**
     * @inheritDoc
     */
    protected function setTags(Receiver $receiver): void
    {
        $receiver->addTag(new Contact(TagService::SOURCE));
    }

    /**
     * @inheridoc
     *
     * @param mixed[] $customer
     * @param bool $isServiceSpecificDataRequired
     *
     * @return Receiver
     *
     * @throws Exception
     */
    protected function formatReceiver(array $customer, bool $isServiceSpecificDataRequired = false): Receiver
    {
        $receiver = parent::formatReceiver($customer, $isServiceSpecificDataRequired);

        if ($customer['isCustomer']) {
            $receiver->setCustomerNumber($customer['customerNumber']);
            $receiver->setRegistered($customer['registered']);
            $receiver->setSalutation($customer['salutation']);
            $receiver->setFirstName($customer['firstName']);
            $receiver->setLastName($customer['lastName']);
        }

        return $receiver;
    }
}
