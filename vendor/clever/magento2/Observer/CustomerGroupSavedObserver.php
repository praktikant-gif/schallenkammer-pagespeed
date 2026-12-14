<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Configuration\SyncConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\ReceiverSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\Tasks\CreateSegmentsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Observer\Helper\CustomerGroupHelper;
use Magento\Customer\Model\Group as CustomerGroup;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;

/**
 * Class CustomerGroupSavedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class CustomerGroupSavedObserver extends BaseObserver
{
    /**
     * @var RequestInterface $request
     */
    private $request;

    /**
     * @var string[] $recipientsEmails ;
     */
    private static $recipientsEmails;

    /**
     * @var Tag $tagForDelete
     */
    private static $tagForDelete;

    /**
     * CustomerGroupSavedObserver constructor.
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
        /** @var CustomerGroup $customerGroup */
        $customerGroup = $observer->getData('data_object');

        /** @var Event $event */
        $event = $observer->getData('event');

        $params = $this->request->getParams();

        if ($event->getName() === 'customer_group_save_before') {
            $this->saveValuesForUpdate($customerGroup->getId());
        } else {
            if (!empty($params['id'])) {
                $this->enqueueTask(new ReceiverSyncTask(new SyncConfiguration(self::$recipientsEmails, [self::$tagForDelete])));
            }

            $this->enqueueTask(new CreateSegmentsTask());
        }
    }

    /**
     * Saves values for next event
     *
     * @param mixed $customerGroupId
     */
    private function saveValuesForUpdate($customerGroupId): void
    {
        if (!empty($customerGroupId)) {
            self::$recipientsEmails = CustomerGroupHelper::getRecipientsEmails($customerGroupId);
            self::$tagForDelete = CustomerGroupHelper::getTag($customerGroupId);
        }
    }
}
