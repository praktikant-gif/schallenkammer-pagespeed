<?php

namespace CleverReach\CleverReachIntegration\Observer\Helper;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\BuyerService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\ContactService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\TagService;

/**
 * Class CustomerGroupHelper
 *
 * @package CleverReach\CleverReachIntegration\Observer\Helper
 */
class CustomerGroupHelper
{
    /**
     * Returns recipients emails based on customer group
     *
     * @param mixed $customerGroupId
     *
     * @return string[]
     */
    public static function getRecipientsEmails($customerGroupId): array
    {
        /** @var BuyerService $buyerService */
        $buyerService = ServiceRegister::getService(BuyerService::CLASS_NAME);
        /** @var ContactService $contactService */
        $contactService = ServiceRegister::getService(ContactService::CLASS_NAME);

        $buyersEmails = $buyerService->getEmailsByCustomerGroup($customerGroupId);
        $contactsEmails = $contactService->getEmailsByCustomerGroup($customerGroupId);

        return array_merge($buyersEmails, $contactsEmails);
    }

    /**
     * Returns store group tag
     *
     * @param mixed $customerGroupId
     *
     * @return Tag
     */
    public static function getTag($customerGroupId): Tag
    {
        /** @var TagService $tagService */
        $tagService = ServiceRegister::getService(TagService::CLASS_NAME);
        return $tagService->getTagsByCustomerGroup($customerGroupId)[0];
    }

    /**
     * Fetches customer's group id from db
     *
     * @param int $customerId
     *
     * @return int
     */
    public static function getActualGroupId(int $customerId): int
    {
        /** @var BuyerService $buyerService */
        $buyerService = ServiceRegister::getService(BuyerService::CLASS_NAME);

        // retrieved as a string. Customer must have a customer group
        [$actualCustomerGroupId] = $buyerService->getCustomerGroupId($customerId);
        return (int)$actualCustomerGroupId;
    }
}
