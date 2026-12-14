<?php
namespace Econsor\Schallenkammer\Debug\Plugin;

use Magento\Quote\Model\QuoteManagement;
use Psr\Log\LoggerInterface;

class QuoteManagementPlugin
{
    protected $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function beforeSubmit(QuoteManagement $subject, \Magento\Quote\Model\Quote $quote)
    {
        $logData = [
            '[Payment Debug] Preparing order from Quote ID' => $quote->getId(),
            'Customer ID' => $quote->getCustomerId(),
            'Store ID' => $quote->getStoreId(),
            'Website ID' => $quote->getStore()->getWebsiteId(),
            'Is Guest' => $quote->getCustomerIsGuest() ? 'Yes' : 'No',
            'Selected Payment Method' => $quote->getPayment()->getMethod(),
            'Grand Total' => $quote->getGrandTotal()
        ];

        $this->logger->info(json_encode($logData));

        return [$quote];
    }
}
