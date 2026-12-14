<?php

namespace Econsor\Schallenkammer\Debug\Plugin;

use Magento\Quote\Model\Quote;
use Psr\Log\LoggerInterface;

class QuoteManagementPlugin
{
    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Constructor
     *
     * @param LoggerInterface $logger
     */
    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Before plugin for submit()
     *
     * @param \Magento\Quote\Model\QuoteManagement $subject
     * @param Quote $quote
     */
    public function beforeSubmit(\Magento\Quote\Model\QuoteManagement $subject, Quote $quote)
    {
        try {
            $payment = $quote->getPayment();
            $method = $payment ? $payment->getMethod() : 'N/A';

            $logData = [
                '[Place Order Debug] Quote ID' => $quote->getId(),
                'Customer ID' => $quote->getCustomerId(),
                'Store ID' => $quote->getStoreId(),
                'Website ID' => $quote->getStore()->getWebsiteId(),
                'Payment Method' => $method,
                'Is Guest?' => $quote->getCustomerIsGuest() ? 'Yes' : 'No',
                'Grand Total' => $quote->getGrandTotal()
            ];

            $this->logger->info(json_encode($logData));
        } catch (\Exception $e) {
            $this->logger->critical('[Place Order Debug] Exception in beforeSubmit plugin: ' . $e->getMessage());
        }
    }
}
