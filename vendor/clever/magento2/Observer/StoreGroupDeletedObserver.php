<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Configuration\SyncConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\ReceiverSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Observer\Helper\StoreGroupHelper;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Model\Group as StoreGroup;

/**
 * Class StoreGroupDeletedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class StoreGroupDeletedObserver extends BaseObserver
{
    /**
     * @var string[] $recipientsEmails;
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
        /** @var StoreGroup $storeGroup */
        $storeGroup = $observer->getData('store_group');

        $this->handleStoreGroupDeleted($event->getName(), $storeGroup);
    }

    /**
     * Handles event
     *
     * @param string $event
     * @param StoreGroup $storeGroup
     *
     * @throws QueryFilterInvalidParamException
     */
    private function handleStoreGroupDeleted(string $event, StoreGroup $storeGroup): void
    {
        if ($event === 'store_group_delete_before') {
            $this->saveValuesFromStoreGroup($storeGroup->getId());
        } else {
            $this->enqueueTask(new ReceiverSyncTask(new SyncConfiguration(self::$recipientsEmails, self::$tagsForDelete)));
        }
    }

    /**
     * Saves values for next event
     *
     * @param mixed $storeGroupId
     */
    private function saveValuesFromStoreGroup($storeGroupId): void
    {
        self::$recipientsEmails = StoreGroupHelper::getRecipientsEmails($storeGroupId);
        self::$tagsForDelete = array_merge(
            [StoreGroupHelper::getStoreGroupTag($storeGroupId)],
            StoreGroupHelper::getUnderlyingTags($storeGroupId)
        );
    }
}
