<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Configuration\SyncConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\ReceiverSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\Tasks\CreateSegmentsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Observer\Helper\StoreGroupHelper;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Model\Group as StoreGroup;

/**
 * Class StoreGroupSavedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class StoreGroupSavedObserver extends BaseObserver
{
    /**
     * @var string[] $recipientsEmails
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
     * StoreGroupSavedObserver constructor.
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
        /** @var StoreGroup $storeGroup */
        $storeGroup = $observer->getData('store_group');
        $params = $this->request->getParam('group');

        if ($event->getName() === 'store_group_save_before') {
            $this->saveValuesForUpdate($storeGroup->getId());
        } else {
            if (!empty($params['group_id'])) {
                $this->enqueueTask(new ReceiverSyncTask(new SyncConfiguration(self::$recipientsEmails, [self::$tagForDelete])));
            }

            $this->enqueueTask(new CreateSegmentsTask());
        }
    }

    /**
     * Saves values for next event
     *
     * @param mixed $storeGroupId
     */
    private function saveValuesForUpdate($storeGroupId): void
    {
        if (!empty($storeGroupId)) {
            self::$recipientsEmails = StoreGroupHelper::getRecipientsEmails($storeGroupId);
            self::$tagForDelete = StoreGroupHelper::getStoreGroupTag($storeGroupId);
        }
    }
}
