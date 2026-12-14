<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Configuration\SyncConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\ReceiverSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Observer\Helper\CustomerGroupHelper;
use Magento\Customer\Model\Group as CustomerGroup;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;

/**
 * Class CustomerGroupDeletedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class CustomerGroupDeletedObserver extends BaseObserver
{
    /**
     * @var Tag $tagForDelete
     */
    private static $tagForDelete;

    /**
     * @var string[] $recipientsEmails;
     */
    private static $recipientsEmails;

    /**
     * @param Observer $observer
     *
     * @throws QueryFilterInvalidParamException
     */
    public function execute(Observer $observer): void
    {
        /** @var Event $event */
        $event = $observer->getData('event');
        /** @var CustomerGroup $customerGroup */
        $customerGroup = $observer->getData('data_object');

        $this->handleCustomerTagDeleted($event->getName(), $customerGroup);
    }

    /**
     * Handles event
     *
     * @param string $event
     * @param CustomerGroup $customerGroup
     *
     * @throws QueryFilterInvalidParamException
     */
    private function handleCustomerTagDeleted(string $event, CustomerGroup $customerGroup): void
    {
        if ($event === 'customer_group_delete_before') {
            $this->saveValuesForUpdate($customerGroup);
        } else {
            Logger::logInfo(
                'Customer tag delete event detected. Tag id: ' . $customerGroup->getId(),
                'Integration'
            );

            $this->enqueueTask(new ReceiverSyncTask(new SyncConfiguration(self::$recipientsEmails, [self::$tagForDelete])));
        }
    }

    /**
     * Saves values for next event
     *
     * @param CustomerGroup $customerGroup
     */
    private function saveValuesForUpdate(CustomerGroup $customerGroup): void
    {
        self::$recipientsEmails = CustomerGroupHelper::getRecipientsEmails($customerGroup->getId());
        self::$tagForDelete = CustomerGroupHelper::getTag($customerGroup->getId());
    }
}
