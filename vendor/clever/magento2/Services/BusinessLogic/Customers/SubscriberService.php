<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Modifier\Value\Decrement;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Special\Contact;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Special\Subscriber;
use CleverReach\CleverReachIntegration\Repository\Customers\SubscriberRepository;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\TagService;
use Exception;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Class SubscriberService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers
 */
class SubscriberService extends BaseReceiverService
{
    public const CLASS_NAME = __CLASS__;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * SubscriberService constructor.
     *
     * @param SubscriberRepository $subscriberRepository
     * @param StoreFactory $storeFactory
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        SubscriberRepository $subscriberRepository,
        StoreFactory $storeFactory,
        StoreManagerInterface $storeManager
    ) {
        $this->receiverRepository = $subscriberRepository;
        $this->storeFactory = $storeFactory;
        $this->storeManager = $storeManager;
    }

    /**
     * Creates subscriber.
     *
     * @param Receiver $receiver
     *
     * @throws NoSuchEntityException
     * @throws AlreadyExistsException
     */
    public function createSubscriber(Receiver $receiver): void
    {
        $this->receiverRepository->create($receiver, $this->storeManager->getStore()->getId());
    }

    /**
     * Updates subscriber.
     *
     * @param Receiver $receiver
     *
     * @throws Exception
     */
    public function updateSubscriber(Receiver $receiver): void
    {
        $this->receiverRepository->update($receiver);
    }

    /**
     * Returns recipients emails by website
     *
     * @param mixed $websiteId
     *
     * @return mixed[]
     */
    public function getEmailsByWebsite($websiteId): array
    {
        /** @var SubscriberRepository $subscriberRepository */
        $subscriberRepository = $this->receiverRepository;

        return $subscriberRepository->getEmailsByWebsite($websiteId);
    }

    /**
     * @inheritDoc
     */
    public function getEmailsByStoreGroup($storeGroupId): array
    {
        /** @var SubscriberRepository $subscriberRepository */
        $subscriberRepository = $this->receiverRepository;

        return $subscriberRepository->getEmailsByStoreGroup($storeGroupId);
    }

    /**
     * @inheritDoc
     */
    public function getEmailsByStore(int $storeId): array
    {
        /** @var SubscriberRepository $subscriberRepository */
        $subscriberRepository = $this->receiverRepository;

        return $subscriberRepository->getEmailsByStore($storeId);
    }

    /**
     * Gets newsletter (subscribers and unsubscribes) by specific email.
     *
     * @param string $email
     *
     * @return Receiver|null
     * @throws Exception
     */
    public function getNewsletterByEmail(string $email): ?Receiver
    {
        /** @var SubscriberRepository $subscriberRepository */
        $subscriberRepository = $this->receiverRepository;
        $receiverData = $subscriberRepository->getNewsletterByEmail($email);

        if ($receiverData !== null) {
            return $this->formatReceiver($receiverData);
        }

        return null;
    }

    /**
     * Gets subscriber by specific email.
     *
     * @param string $email
     *
     * @return Receiver|null
     *
     * @throws Exception
     */
    public function getSubscriberByEmail(string $email): ?Receiver
    {
        /** @var SubscriberRepository $subscriberRepository */
        $subscriberRepository = $this->receiverRepository;
        $receiverData = $subscriberRepository->getSubscriberByEmail($email);

        if ($receiverData !== null) {
            return $this->formatReceiver($receiverData);
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    protected function setTags(Receiver $receiver): void
    {
        $receiver->addModifier(new Decrement('tags', (string)(new Contact(TagService::SOURCE))));
        $receiver->addTag(new Subscriber(TagService::SOURCE));
    }

    /**
     * @param mixed[] $customer
     *
     * @param bool $isServiceSpecificDataRequired
     *
     * @return Receiver
     *
     * @throws Exception
     */
    protected function formatReceiver(array $customer, bool $isServiceSpecificDataRequired = false): Receiver
    {
        $receiver = parent::formatReceiver($customer, $isServiceSpecificDataRequired);
        $receiver->setSalutation(!empty($customer['salutation']) ? $customer['salutation'] : '');
        $receiver->setFirstName(!empty($customer['firstName']) ? $customer['firstName'] : '');
        $receiver->setLastName(!empty($customer['lastName']) ? $customer['lastName'] : '');

        $receiver->setCustomerNumber($customer['id'] != 0 ? $customer['id'] : '');

        return $receiver;
    }
}
