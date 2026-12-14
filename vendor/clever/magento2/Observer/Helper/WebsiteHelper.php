<?php

namespace CleverReach\CleverReachIntegration\Observer\Helper;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\BuyerService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\ContactService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\SubscriberService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\TagService;

/**
 * Class WebsiteHelper
 *
 * @package CleverReach\CleverReachIntegration\Observer\Helper
 */
class WebsiteHelper
{
    /**
     * Returns recipients based on websiteId
     *
     * @param mixed $websiteId
     *
     * @return mixed[]
     */
    public static function getRecipientsEmails($websiteId): array
    {
        /** @var BuyerService $buyerService */
        $buyerService = ServiceRegister::getService(BuyerService::CLASS_NAME);
        /** @var ContactService $contactService */
        $contactService = ServiceRegister::getService(ContactService::CLASS_NAME);
        /** @var SubscriberService $subscribersService */
        $subscribersService = ServiceRegister::getService(SubscriberService::CLASS_NAME);

        $buyersEmails = $buyerService->getEmailsByWebsite($websiteId);
        $contactsEmails = $contactService->getEmailsByWebsite($websiteId);
        $subscribersEmails = $subscribersService->getEmailsByWebsite($websiteId);

        return array_merge($buyersEmails, $contactsEmails, $subscribersEmails);
    }

    /**
     * Returns tag by website id
     *
     * @param mixed $websiteId
     *
     * @return Tag
     */
    public static function getWebsiteTag($websiteId): Tag
    {
        /** @var TagService $tagService */
        $tagService = ServiceRegister::getService(TagService::CLASS_NAME);

        return $tagService->getTagsByWebsite($websiteId)[0];
    }

    /**
     * Returns tags of website underlying tags (StoreGroup, Store).
     *
     * @param mixed $websiteId
     *
     * @return mixed[]
     */
    public static function getUnderlyingTags($websiteId): array
    {
        // Those entities are automatically deleted without event emitted
        /** @var TagService $tagService */
        $tagService = ServiceRegister::getService(TagService::CLASS_NAME);

        return $tagService->getUnderlyingWebsiteTags($websiteId);
    }
}
