<?php

namespace CleverReach\CleverReachIntegration\Observer\Automation;

use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;

class QuoteDeletedObserver extends BaseAutomationObserver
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

        if ($quote && $quote->getId() !== null) {
            $this->deleteRecord($quote->getId());
        }
    }
}
