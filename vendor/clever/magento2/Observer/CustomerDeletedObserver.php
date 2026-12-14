<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\DeactivateReceiverTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use Magento\Customer\Model\Customer;
use Magento\Framework\Event\Observer;

/**
 * Class CustomerDeletedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class CustomerDeletedObserver extends BaseObserver
{
    /**
     * @param Observer $observer
     */
    public function execute(Observer $observer): void
    {
        /** @var Customer $customer */
        $customer = $observer->getEvent()->getData('customer');

        Logger::logInfo('Customer deleted event detected. Customer email: ' . $customer->getEmail(), 'Integration');
        $this->enqueueTask(new DeactivateReceiverTask($customer->getEmail()));
    }
}
