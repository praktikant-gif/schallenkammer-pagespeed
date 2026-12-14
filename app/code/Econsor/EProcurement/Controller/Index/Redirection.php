<?php

namespace Econsor\EProcurement\Controller\Index;

use \Magento\Framework\App\Action\Context;
use \Magento\Framework\App\Action\Action;
use \Magento\Customer\Model\Session as CustomerSession;
use \Magento\Framework\App\Action\HttpGetActionInterface;
use \Magento\Checkout\Model\Cart;

class Redirection extends Action implements HttpGetActionInterface
{
	protected $customerSession;
	protected $cart;
	
    public function __construct(
        CustomerSession  $customerSession,
        Cart             $cart,
        Context          $context,
        array            $data = []
    )
    {
        $this->customerSession = $customerSession;
        $this->cart = $cart;
        parent::__construct($context);
    }

    public function execute()
    {
        //empty cart and custom session
        $this->customerSession->unsEProcData();
        $this->cart->truncate()->save();
    }
}
