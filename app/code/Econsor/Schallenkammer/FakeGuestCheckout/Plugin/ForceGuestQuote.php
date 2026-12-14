<?php
namespace Econsor\Schallenkammer\FakeGuestCheckout\Plugin;

use Psr\Log\LoggerInterface;
use Magento\Quote\Model\Quote;

class ForceGuestQuote
{
    protected $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function afterGetCustomerId(Quote $subject, $result)
    {
        $this->logger->debug('[FakeGuestCheckout] afterGetCustomerId triggered. Original CustomerId: ' . var_export($result, true));

        $bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 10);
        foreach ($bt as $frame) {
            if (
                isset($frame['class']) &&
                (
                    str_contains($frame['class'], 'PaymentBooster') || 
                    str_contains($frame['class'], 'ConfigProvider') || 
                    str_contains($frame['class'], 'PaymentInformationManagement')
                )
            ) {
                $this->logger->debug('[FakeGuestCheckout] Overriding CustomerId to NULL for class: ' . $frame['class']);
                return null;
            }
        }

        $this->logger->debug('[FakeGuestCheckout] CustomerId left unchanged.');
        return $result;
    }
}
