<?php

namespace CleverReach\CleverReachIntegration\Observer\Helper;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\BuyerService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\ContactService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\SubscriberService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\TagService;

/**
 * Class StoreHelper
 *
 * @package CleverReach\CleverReachIntegration\Observer\Helper
 */
class StoreHelper
{
    /**
     * Returns recipients based on websiteId
     *
     * @param int $storeId
     *
     * @return mixed[]
     */
    public static function getRecipientsEmails(int $storeId): array
    {
        /** @var BuyerService $buyerService */
        $buyerService = ServiceRegister::getService(BuyerService::CLASS_NAME);
        /** @var ContactService $contactService */
        $contactService = ServiceRegister::getService(ContactService::CLASS_NAME);
        /** @var SubscriberService $subscribersService */
        $subscribersService = ServiceRegister::getService(SubscriberService::CLASS_NAME);

        $buyersEmails = $buyerService->getEmailsByStore($storeId);
        $contactsEmails = $contactService->getEmailsByStore($storeId);
        $subscribersEmails = $subscribersService->getEmailsByStore($storeId);

        return array_merge($buyersEmails, $contactsEmails, $subscribersEmails);
    }

    /**
     * Returns tags by storeId
     *
     * @param int $storeId
     *
     * @return Tag
     */
    public static function getTag(int $storeId): Tag
    {
        /** @var TagService $tagService */
        $tagService = ServiceRegister::getService(TagService::CLASS_NAME);

        return $tagService->getTagsByStore($storeId)[0];
    }
}
