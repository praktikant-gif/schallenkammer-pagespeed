<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Configuration\SyncConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\ReceiverSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Observer\Helper\WebsiteHelper;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Model\Website;

/**
 * Class WebsiteDeletedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class WebsiteDeletedObserver extends BaseObserver
{
    /**
     * @var mixed[] $recipientsEmails;
     */
    private static $recipientsEmails;

    /**
     * @var Tag[] $tagsForDelete
     */
    private static $tagsForDelete;

    /**
     * @param Observer $observer
     *
     * @throws QueryFilterInvalidParamException
     */
    public function execute(Observer $observer): void
    {
        /** @var Event $event */
        $event = $observer->getData('event');

        /** @var Website $website */
        $website = $observer->getData('website');

        $this->handleWebsiteDeleted($event->getName(), $website);
    }

    /**
     * Handles event
     *
     * @param string $event
     * @param Website $website
     *
     * @throws QueryFilterInvalidParamException
     */
    private function handleWebsiteDeleted(string $event, Website $website): void
    {
        if ($event === 'website_delete_before') {
            $this->saveValuesFromWebsite($website->getId());
        } else {
            $this->enqueueTask(new ReceiverSyncTask(new SyncConfiguration(self::$recipientsEmails, self::$tagsForDelete)));
        }
    }

    /**
     * Saves values for next event
     *
     * @param mixed $websiteId
     */
    private function saveValuesFromWebsite($websiteId): void
    {
        self::$recipientsEmails = WebsiteHelper::getRecipientsEmails($websiteId);
        self::$tagsForDelete = array_merge(
            [WebsiteHelper::getWebsiteTag($websiteId)],
            WebsiteHelper::getUnderlyingTags($websiteId)
        );
    }
}
