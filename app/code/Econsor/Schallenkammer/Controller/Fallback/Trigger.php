<?php
namespace Econsor\Schallenkammer\Controller\Fallback;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Sales\Model\Service\OrderService;
use Magento\Quote\Model\QuoteManagement;
use Psr\Log\LoggerInterface;

class Trigger extends Action
{
    protected $resultJsonFactory;
    protected $checkoutSession;
    protected $quoteRepository;
    protected $customerSession;
    protected $quoteManagement;
    protected $logger;

    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        CheckoutSession $checkoutSession,
        CartRepositoryInterface $quoteRepository,
        CustomerSession $customerSession,
        QuoteManagement $quoteManagement,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->checkoutSession = $checkoutSession;
        $this->quoteRepository = $quoteRepository;
        $this->customerSession = $customerSession;
        $this->quoteManagement = $quoteManagement;
        $this->logger = $logger;
    }

    public function execute()
    {
        try {
            $quote = $this->checkoutSession->getQuote();

            if (!$quote || !$quote->getId() || !$quote->getItemsCount()) {
                return $this->resultJsonFactory->create()->setData([
                    'success' => false,
                    'message' => 'Invalid or empty quote.'
                ]);
            }

            if (!$this->customerSession->isLoggedIn()) {
						    return $this->resultJsonFactory->create()->setData([
						        'success' => false,
						        'error' => 'Fallback only allowed for logged-in users.'
						    ]);
						}


            // Set default payment method
            $payment = $quote->getPayment();

            
							if (!$payment->getMethod()) {
							    $payment->setMethod('checkmo');
							    $this->logger->info('[ForceOrder-CONTROLLER] 💡 Payment method was empty. Forced to checkmo.');
							} else {

								// hone to aise dynamically set chahie, per paypal ka error yhan bhi aa jata order place krte hoe + card hum yhan se process krne ni lge :D so abhi
            // k lie phir checkmo hi kr de

								$payment->setMethod('checkmo');
								
							    $this->logger->info('[ForceOrder-CONTROLLER] 🔍 Payment method already set: ' . $payment->getMethod());
							}


            // Set default shipping if not set
            if (!$quote->getShippingAddress()->getShippingMethod()) {
                $quote->getShippingAddress()->setShippingMethod('tablerate_bestway');
            }

            // Collect totals before placing order
            $quote->collectTotals()->save();

            // Place order
            $order = $this->quoteManagement->submit($quote);

            if ($order && $order->getId()) {
					    // Set session data for success page (leave this intact)
					    $this->checkoutSession
					        ->setLastQuoteId($quote->getId())
					        ->setLastSuccessQuoteId($quote->getId())
					        ->setLastOrderId($order->getId())
					        ->setLastRealOrderId($order->getIncrementId())
					        ->setLastOrderStatus($order->getStatus());

					    // ✅ DO NOT deactivate/delete quote or clear session yet!

					    return $this->resultJsonFactory->create()->setData([
					        'success' => true,
					        'redirect' => $this->_url->getUrl('checkout/onepage/success')
					    ]);
					}
					 else {
                return $this->resultJsonFactory->create()->setData([
                    'success' => false,
                    'message' => 'Order creation failed.'
                ]);
            }

        } catch (\Exception $e) {
            return $this->resultJsonFactory->create()->setData([
                'success' => false,
                'message' => 'Exception: ' . $e->getMessage()
            ]);
        }
    }
}
