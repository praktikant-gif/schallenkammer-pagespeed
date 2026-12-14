<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Configuration\SyncConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\ReceiverSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\Tasks\CreateSegmentsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Observer\Helper\StoreHelper;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Model\Store;

/**
 * Class StoreSavedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class StoreSavedObserver extends BaseObserver
{
    /**
     * @var mixed[] $recipientsEmails;
     */
    private static $recipientsEmails;

    /**
     * @var Tag $tagForDelete
     */
    private static $tagForDelete;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * StoreSavedObserver constructor.
     *
     * @param RequestInterface $request
     */
    public function __construct(RequestInterface $request)
    {
        $this->request = $request;
    }

    /**
     * @param Observer $observer
     *
     * @throws QueryFilterInvalidParamException
     */
    public function execute(Observer $observer): void
    {
        /** @var Event $event */
        $event = $observer->getData('event');
        /** @var Store $store */
        $store = $observer->getData('store');
        $params = $this->request->getParam('store');

        if ($event->getName() === 'store_save_before') {
            $this->saveValuesForUpdate($store->getId());
        } else {
            if (!empty($params['store_id'])) {
                $this->enqueueTask(new ReceiverSyncTask(new SyncConfiguration(self::$recipientsEmails, [self::$tagForDelete])));
            }

            $this->enqueueTask(new CreateSegmentsTask());
        }
    }

    /**
     * Saves values for next event
     *
     * @param mixed $storeId
     */
    private function saveValuesForUpdate($storeId): void
    {
        if (!empty($storeId)) {
            self::$recipientsEmails = StoreHelper::getRecipientsEmails($storeId);
            self::$tagForDelete = StoreHelper::getTag($storeId);
        }
    }
}
