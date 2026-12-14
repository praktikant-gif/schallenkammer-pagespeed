<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Events\Event;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\DeactivateReceiverTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use Exception;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Event\Observer;
use Magento\Newsletter\Model\Subscriber;

/**
 * Class SubscriberDeletedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class SubscriberDeletedObserver extends BaseObserver
{
    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepositoryInterface;

    /**
     * ProductViewObserver constructor.
     *
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     */
    public function __construct(CustomerRepositoryInterface $customerRepositoryInterface)
    {
        $this->customerRepositoryInterface = $customerRepositoryInterface;
    }

    /**
     * @param Observer $observer
     */
    public function execute(Observer $observer): void
    {
        /** @var Subscriber $subscriber */
        $subscriber = $observer->getEvent()->getData('subscriber');

        try {
            $customer = $this->customerRepositoryInterface->getById($subscriber->getCustomerId());
            $this->getEventHandler()->handle(Event::buyerUpdated($customer->getEmail()));
        } catch (Exception $exception) {
            // customer with given id doesn't exist, so deactivation is required
            $this->enqueueTask(new DeactivateReceiverTask($subscriber->getEmail()));
        }

        Logger::logInfo(
            'Subscriber event deleted event detected. Subscriber email: ' . $subscriber->getEmail(),
            'Integration'
        );
    }
}
