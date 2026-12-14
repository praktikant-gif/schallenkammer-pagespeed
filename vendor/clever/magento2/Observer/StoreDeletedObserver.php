<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Configuration\SyncConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\ReceiverSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Observer\Helper\StoreHelper;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Model\Store;

/**
 * Class StoreDeletedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class StoreDeletedObserver extends BaseObserver
{
    /**
     * @var mixed[] $recipientsEmails ;
     */
    private static $recipientsEmails;

    /**
     * @var Tag $tagForDelete
     */
    private static $tagForDelete;

    /**
     * @param Observer $observer
     *
     * @throws QueryFilterInvalidParamException
     */
    public function execute(Observer $observer): void
    {
        /** @var Event $event */
        $event = $observer->getData('event');
        /** @var Store $storeGroup */
        $storeGroup = $observer->getData('store');

        $this->handleStoreDeleted($event->getName(), $storeGroup);
    }

    /**
     * Handles event
     *
     * @param string $event
     * @param Store $store
     *
     * @throws QueryFilterInvalidParamException
     */
    private function handleStoreDeleted(string $event, Store $store): void
    {
        if ($event === 'store_delete_before') {
            $this->saveValuesFromStoreGroup($store);
        } else {
            $this->enqueueTask(new ReceiverSyncTask(new SyncConfiguration(self::$recipientsEmails, [self::$tagForDelete])));
        }
    }

    /**
     * Saves values for next event
     *
     * @param Store $store
     */
    private function saveValuesFromStoreGroup(Store $store): void
    {
        self::$recipientsEmails = StoreHelper::getRecipientsEmails($store->getId());
        self::$tagForDelete = StoreHelper::getTag($store->getId());
    }
}
