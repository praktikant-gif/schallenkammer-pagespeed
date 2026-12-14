<?php

namespace Econsor\Schallenkammer\ForceOrderPlacement\Plugin;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\UrlInterface;
use Magento\Customer\Model\Session as CustomerSession;

class CheckoutSubmitPlugin
{
    protected $checkoutSession;
    protected $cartManagement;
    protected $redirect;
    protected $urlBuilder;
    protected $customerSession;

    public function __construct(
        CheckoutSession $checkoutSession,
        CartManagementInterface $cartManagement,
        RedirectInterface $redirect,
        UrlInterface $urlBuilder,
        CustomerSession $customerSession
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->cartManagement = $cartManagement;
        $this->redirect = $redirect;
        $this->urlBuilder = $urlBuilder;
        $this->customerSession = $customerSession;
    }

    public function aroundExecute(\Magento\Checkout\Controller\Onepage\SaveOrder $subject, \Closure $proceed)
    {
        try {
            $quote = $this->checkoutSession->getQuote();
            if (
                $this->customerSession->isLoggedIn() &&
                $quote->getPayment()->getMethod() === 'checkmo' &&
                $quote->getIsActive()
            ) {
                // Force place order
                $orderId = $this->cartManagement->placeOrder($quote->getId());

                // Deactivate quote after order is placed
                $quote->setIsActive(false)->save();

                // Redirect to success page
                $url = $this->urlBuilder->getUrl('checkout/onepage/success');
                $this->redirect->redirect($subject->getResponse(), $url);
                return;
            }
        } catch (\Exception $e) {
            // fallback
        }

        // fallback to Magento's original flow
        return $proceed();
    }
}
