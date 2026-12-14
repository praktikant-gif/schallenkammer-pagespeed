<?php

namespace CleverReach\CleverReachIntegration\Observer\Automation;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\QuoteService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\StoreAutomationService;
use Exception;
use Magento\Checkout\Model\Session;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Newsletter\Model\Subscriber;
use Magento\Quote\Model\Quote\Address;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Class CheckoutObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer\Automation
 */
class CheckoutObserver extends BaseAutomationObserver
{
    /**
     * @var Subscriber
     */
    protected $_subscriber;

    /**
     * @var Session
     */
    private $session;

    public const CR_EMAL_SUFIX = 'cr_email';

    /**
     * @param Subscriber $subscriber
     * @param Session $session
     * @param QuoteService $quoteService
     * @param StoreAutomationService $storeAutomationService
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Subscriber $subscriber,
        Session $session,
        QuoteService $quoteService,
        StoreAutomationService $storeAutomationService,
        StoreManagerInterface $storeManager
    ) {
        parent::__construct($quoteService, $storeAutomationService, $storeManager);
        $this->_subscriber = $subscriber;
        $this->session = $session;
    }

    /**
     * Subscribe to newsletters if customer checked the checkbox
     *
     * @param Observer $observer
     *
     * @return CheckoutObserver|void
     *
     * @throws NoSuchEntityException
     */
    public function execute(Observer $observer)
    {
        if (!$this->isAbandonedCartFunctionsEnabled()) {
            return;
        }

        /** @var Address $quoteAddress */
        // @phpstan-ignore-next-line
        $quoteAddress = $observer->getQuoteAddress();
        if (!$quoteAddress) {
            return;
        }

        $quote = $quoteAddress->getQuote();
        $email = $this->session->getData(self::CR_EMAL_SUFIX);

        if (!$email) {
            $email = $quote->getCustomerEmail();
        }

        if ($email) {
            try {

                if ($quote !== null && $quote->getItemsCount() > 0 && $quote->getIsActive()) {
                    $this->createOrUpdateRecord($quote, $email);
                }

                if ($this->session->getData($quote->getId(), true)) {
                    $this->_subscriber->subscribe($email);
                }
            } catch (Exception $e) {
                Logger::logError($e->getMessage() . ' to ' . $email, 'Integration');
            }
        }

        return $this;
    }
}
