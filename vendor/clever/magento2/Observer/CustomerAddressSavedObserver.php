<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Events\Event;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use Magento\Framework\Event\Observer;

class CustomerAddressSavedObserver extends BaseObserver
{
    /**
     * @param Observer $observer
     *
     * @throws QueryFilterInvalidParamException
     */
    public function execute(Observer $observer): void
    {
        // @phpstan-ignore-next-line
        $customerEmail = $observer->getCustomerAddress()->getCustomer()->getEmail();

        Logger::logInfo('Customer address changed event detected. Customer email: ' . $customerEmail, 'Integration');

        $this->getEventHandler()->handle(Event::buyerUpdated($customerEmail));
    }
}
