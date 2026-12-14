<?php

namespace CleverReach\CleverReachIntegration\Observer\Automation;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\Contracts\OrderService as BaseOrderService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Orders\OrderService;
use Magento\Customer\Model\Data\Customer;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;

/**
 * Class QuoteSavedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer\Automation
 */
class QuoteSavedObserver extends BaseAutomationObserver
{
    /**
     * @param Observer $observer
     *
     * @return void
     *
     * @throws NoSuchEntityException
     */
    public function execute(Observer $observer): void
    {
        if (!$this->isAbandonedCartFunctionsEnabled()) {
            return;
        }

        /** @var Quote $quote */
        // @phpstan-ignore-next-line
        $quote = $observer->getQuote();
        /** @var Customer $customer */
        $customer = $quote->getCustomer();
        $customerEmail = $customer->getEmail() ?? '';

        if (!$quote->getIsActive() || $quote->getItemsCount() === 0) {
            $this->deleteRecord($quote->getId());
        } else {
            $this->createOrUpdateRecord($quote, $customerEmail, true);
        }
    }

    /**
     * Retrieves order service.
     *
     * @return OrderService
     */
    protected function getOrderService(): OrderService
    {
        /** @var OrderService $orderService */
        $orderService = ServiceRegister::getService(BaseOrderService::CLASS_NAME);

        return $orderService;
    }
}
