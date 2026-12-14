<?php
namespace Econsor\Schallenkammer\Plugin;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Http\Context;

class CustomerDataContext
{
    protected $customerSession;
    protected $httpContext;

    public function __construct(
        Session $customerSession,
        Context $httpContext
    ) {
        $this->customerSession = $customerSession;
        $this->httpContext = $httpContext;
    }

    public function aroundDispatch(
        \Magento\Framework\App\ActionInterface $subject,
        \Closure $proceed,
        \Magento\Framework\App\RequestInterface $request
    ) {
        $customer = $this->customerSession->getCustomer();
        if ($customer && $customer->getId()) {
            $this->httpContext->setValue('customer_id', $customer->getId(), false);
            $this->httpContext->setValue('customer_email', $customer->getEmail(), false);
        }

        return $proceed($request);
    }
}