<?php

namespace CleverReach\CleverReachIntegration\Observer\Helper;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\BuyerService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\ContactService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\SubscriberService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\TagService;

/**
 * Class StoreGroupHelper
 *
 * @package CleverReach\CleverReachIntegration\Observer\Helper
 */
class StoreGroupHelper
{
    /**
     * Returns recipients emails based on store group
     *
     * @param mixed $storeGroupId
     *
     * @return string[]
     */
    public static function getRecipientsEmails($storeGroupId): array
    {
        /** @var BuyerService $buyerService */
        $buyerService = ServiceRegister::getService(BuyerService::CLASS_NAME);
        /** @var ContactService $contactService */
        $contactService = ServiceRegister::getService(ContactService::CLASS_NAME);
        /** @var SubscriberService $subscribersService */
        $subscribersService = ServiceRegister::getService(SubscriberService::CLASS_NAME);

        $buyersEmails = $buyerService->getEmailsByStoreGroup($storeGroupId);
        $contactsEmails = $contactService->getEmailsByStoreGroup($storeGroupId);
        $subscribersEmails = $subscribersService->getEmailsByStoreGroup($storeGroupId);

        return array_merge($buyersEmails, $contactsEmails, $subscribersEmails);
    }

    /**
     * Returns store group tag
     *
     * @param mixed $storeGroupId
     *
     * @return Tag
     */
    public static function getStoreGroupTag($storeGroupId): Tag
    {
        /** @var TagService $tagService */
        $tagService = ServiceRegister::getService(TagService::CLASS_NAME);

        return $tagService->getTagsByStoreGroup($storeGroupId)[0];
    }

    /**
     * Returns store tags of certain store group
     *
     * @param mixed $storeGroupId
     *
     * @return Tag[]
     */
    public static function getUnderlyingTags($storeGroupId): array
    {
        /** @var TagService $tagService */
        $tagService = ServiceRegister::getService(TagService::CLASS_NAME);

        return $tagService->getStoreTagsByStoreGroup($storeGroupId);
    }
}
