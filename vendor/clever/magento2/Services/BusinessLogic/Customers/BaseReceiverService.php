<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\Contracts\OrderService as BaseOrderService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Modifier\Value\Decrement;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Special\Contact;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Special\Subscriber;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Repository\Customers\ReceiverRepository;
use CleverReach\CleverReachIntegration\Repository\Orders\OrderItemRepository;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\Contracts\ReceiverService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Orders\OrderService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\TagService;
use DateTime;
use Exception;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;
use Magento\Store\Model\Store;

/**
 * Class BaseReceiverService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers
 */
abstract class BaseReceiverService implements ReceiverService
{
    /**
     * @var TagService
     */
    protected $tagService;

    /**
     * @var ConfigService
     */
    protected $configService;

    /**
     * @var ReceiverRepository
     */
    protected $receiverRepository;

    /**
     * @var OrderItemRepository $orderItemRepository
     */
    protected $orderItemRepository;

    /**
     * @var StoreFactory $storeFactory
     */
    protected $storeFactory;

    /**
     * Retrieves receiver from the integrated system.
     *
     * @param string $email Receiver identifier.
     *
     * @param bool $isServiceSpecificDataRequired
     *
     * @return Receiver | null
     *
     * @throws Exception
     */
    public function getReceiver($email, $isServiceSpecificDataRequired = false): ?Receiver
    {
        $receiverData = $this->receiverRepository->getByEmail($email, $this->getConfigService()->getOrdersOlderThanOneYearIncluded());

        if ($receiverData === null) {
            return null;
        }

        $receiver = $this->formatReceiver($receiverData, $isServiceSpecificDataRequired);
        $this->setTags($receiver);

        return $receiver;
    }

    /**
     * Retrieves a batch of receivers.
     *
     * @param string[] $emails List of receiver emails used for retrieval.
     * @param bool $isServiceSpecificDataRequired Specifies whether service should provide service specific data.
     *
     * @return Receiver[]
     *
     * @throws Exception
     */
    public function getReceiverBatch(array $emails, $isServiceSpecificDataRequired = false): ?array
    {
        $receiversData = $this->receiverRepository->getByEmails($emails, $this->getConfigService()->getOrdersOlderThanOneYearIncluded());

        if (empty($receiversData)) {
            return [];
        }

        $receivers = array_map(
            function ($t) use ($isServiceSpecificDataRequired) {
                return $this->formatReceiver($t, $isServiceSpecificDataRequired);
            },
            $receiversData
        );

        foreach ($receivers as $receiver) {
            $this->setTags($receiver);
        }

        return $receivers;
    }

    /**
     * Retrieves list of receiver emails provided by the integration.
     *
     * @return string[]
     */
    public function getReceiverEmails(): array
    {
        $emails = $this->receiverRepository->getEmails();

        $result = [];

        foreach ($emails as $email) {
            $result[] = $email;
        }

        return $result;
    }

    /**
     * Performs subscribe specific actions.
     *
     * @param Receiver $receiver
     *
     * @return void
     */
    public function subscribe(Receiver $receiver): void
    {
        $receiver->addModifier(new Decrement('tags', (string)(new Contact(ConfigService::INTEGRATION_NAME))));
        $receiver->addTag(new Subscriber(ConfigService::INTEGRATION_NAME));
    }

    /**
     * Performs unsubscribe specific actions.
     *
     * @param Receiver $receiver
     *
     * @return void
     */
    public function unsubscribe(Receiver $receiver): void
    {
        $receiver->addModifier(new Decrement('tags', (string)(new Subscriber(ConfigService::INTEGRATION_NAME))));
    }

    /**
     * Sets receiver tags.
     *
     * @param Receiver $receiver
     *
     * @return void
     */
    protected function setTags(Receiver $receiver): void
    {
    }

    /**
     * Formats receiver
     *
     * @param mixed[] $customer
     *
     * @param bool $isServiceSpecificDataRequired
     *
     * @return Receiver
     * @throws Exception
     */
    protected function formatReceiver(array $customer, bool $isServiceSpecificDataRequired = false): Receiver
    {
        $receiver = new Receiver();

        $receiver->setEmail($customer['email']);
        $receiver->setActivated($customer['activated']);

        if (!empty($customer['birthday'])) {
            $birthDay = DateTime::createFromFormat('Y-m-d', $customer['birthday']) ?: null;
            $receiver->setBirthday($birthDay);
        }

        if (!empty($customer['shop'])) {
            $storeFactory = $this->storeFactory->create()
                ->addFieldToFilter('store_id', $customer['shop']);

            /** @var Store $store */
            $store = $storeFactory->getFirstItem();
            $receiver->setShop(TagService::SOURCE . ' - ' . $store->getName());
            $receiver->setSource($store->getBaseUrl());

            $tags = $this->getTagService()->getCommonTags($customer['shop'], $customer['groupId']);
            $receiver->setTags($tags);
        }

        $this->setStreetParams($customer, $receiver);
        $this->setOrderDataParams($receiver, $customer);

        return $receiver;
    }

    /**
     * @param mixed[] $customer
     * @param Receiver $receiver
     */
    protected function setStreetParams(array $customer, Receiver $receiver): void
    {
        if (isset($customer['street'])) {
            $receiver->setStreet($customer['street']);
            $receiver->setZip($customer['zip']);
            $receiver->setCity($customer['city']);
            $receiver->setCompany($customer['company']);
            $receiver->setState($customer['state']);
            $receiver->setCountry($customer['county']);
            $receiver->setPhone($customer['phone']);
        }
    }

    /**
     * @param Receiver $receiver
     * @param mixed[] $customer
     */
    protected function setOrderDataParams(Receiver $receiver, array $customer): void
    {
        if (isset($customer['orderCount']) && $customer['orderCount'] > 0) {
            $lastOrderDate = DateTime::createFromFormat('Y-m-d H:i:s', $customer['lastOrderDate']) ?: null;
            $receiver->setLastOrderDate($lastOrderDate);
            $receiver->setOrderCount($customer['orderCount']);
            $receiver->setTotalSpent(number_format($customer['totalSpent'], 2));
        }
    }

    /**
     * @param Receiver $receiver
     * @param bool $includeAllOrders
     *
     * @throws Exception
     */
    protected function setOrderData(Receiver $receiver, bool $includeAllOrders): void
    {
        $orderItems = $this->getOrdersService()->getOrderItemsByCustomerEmail(
            $receiver->getEmail(),
            $includeAllOrders
        );

        $receiver->setOrderItems($orderItems);

        foreach ($orderItems as $item) {
            foreach ($item->getCategories() as $category) {
                $tag = new Tag(TagService::SOURCE, $category->getValue());
                $tag->setType('Category');
                $receiver->addTag($tag);
            }
        }
    }

    /**
     * @return TagService
     */
    protected function getTagService(): TagService
    {
        if ($this->tagService === null) {
            /** @var TagService $tagService */
            $tagService = ServiceRegister::getService(TagService::CLASS_NAME);
            $this->tagService = $tagService;
        }

        return $this->tagService;
    }

    /**
     * @return ConfigService
     */
    protected function getConfigService(): ConfigService
    {
        if ($this->configService === null) {
            /** @var ConfigService $configService */
            $configService = ServiceRegister::getService(Configuration::CLASS_NAME);
            $this->configService = $configService;
        }

        return $this->configService;
    }

    /**
     * @return OrderService
     */
    private function getOrdersService(): OrderService
    {
        /** @var OrderService $orderService */
        $orderService = ServiceRegister::getService(BaseOrderService::class);

        return $orderService;
    }
}
