<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Modifier\Value\Decrement;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Special\Buyer;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Special\Contact;
use CleverReach\CleverReachIntegration\Repository\Customers\BuyerRepository;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\TagService;
use Exception;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;

/**
 * Class BuyerService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers
 */
class BuyerService extends BaseReceiverService
{
    public const CLASS_NAME = __CLASS__;

    /**
     * BuyerService constructor.
     *
     * @param BuyerRepository $buyerRepository
     * @param StoreFactory $storeFactory
     */
    public function __construct(BuyerRepository $buyerRepository, StoreFactory $storeFactory)
    {
        $this->receiverRepository = $buyerRepository;
        $this->storeFactory = $storeFactory;
    }

    /**
     * @param mixed $websiteId
     *
     * @return mixed[]
     */
    public function getEmailsByWebsite($websiteId): array
    {
        /** @var BuyerRepository $buyerRepository */
        $buyerRepository = $this->receiverRepository;

        return $buyerRepository->getEmailsByWebsite($websiteId);
    }

    /**
     * @param mixed $storeGroupId
     *
     * @return mixed[]
     */
    public function getEmailsByStoreGroup($storeGroupId): array
    {
        /** @var BuyerRepository $buyerRepository */
        $buyerRepository = $this->receiverRepository;

        return $buyerRepository->getEmailsByStoreGroup($storeGroupId);
    }

    /**
     * @param int $storeId
     *
     * @return mixed[]
     */
    public function getEmailsByStore(int $storeId): array
    {
        /** @var BuyerRepository $buyerRepository */
        $buyerRepository = $this->receiverRepository;

        return $buyerRepository->getEmailsByStore($storeId);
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
        /** @var BuyerRepository $buyerRepository */
        $buyerRepository = $this->receiverRepository;

        return $buyerRepository->getEmailsByCustomerGroup($customerGroupId);
    }

    /**
     * Retrieves group id for customer
     *
     * @param int $customerId
     *
     * @return mixed[]
     */
    public function getCustomerGroupId(int $customerId): array
    {
        /** @var BuyerRepository $buyerRepository */
        $buyerRepository = $this->receiverRepository;

        return $buyerRepository->getCustomerGroupId($customerId);
    }

    /**
     * @inheritDoc
     */
    protected function setTags(Receiver $receiver): void
    {
        $receiver->addTag(new Buyer(TagService::SOURCE));
        $receiver->addModifier(new Decrement('tags', (string)(new Contact(TagService::SOURCE))));
    }

    /**
     * @inheritDoc
     *
     * @throws Exception
     */
    protected function formatReceiver(array $customer, bool $isServiceSpecificDataRequired = false): Receiver
    {
        $receiver = parent::formatReceiver($customer, $isServiceSpecificDataRequired);

        $receiver->setSalutation($customer['salutation']);
        $receiver->setFirstName($customer['firstName']);
        $receiver->setLastName($customer['lastName']);

        if (!$customer['isGuest']) {
            $receiver->setCustomerNumber($customer['customerNumber']);
            $receiver->setRegistered($customer['registered']);
        }

        if ($isServiceSpecificDataRequired && isset($customer['orderCount']) && $customer['orderCount'] > 0) {
            $this->setOrderData($receiver, $this->getConfigService()->getOrdersOlderThanOneYearIncluded());
        }

        return $receiver;
    }
}
