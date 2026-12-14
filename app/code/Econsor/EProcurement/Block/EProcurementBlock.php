<?php

namespace Econsor\EProcurement\Block;

use \Magento\Framework\View\Element\Template;
use \Econsor\EProcurement\Model\EProc;
use \Magento\Framework\View\Element\Template\Context;
use \Magento\Checkout\Helper\Data;
use \Magento\Checkout\Model\Session;
use \Magento\Checkout\Model\Cart;


class EProcurementBlock extends Template{

	public function __construct
	(
		EProc $eProc,
		Context $context,
		Data $checkoutHelper,
        Session $checkoutSession,
        Cart $cart,
		array $data = []
	)
	{
		$this->eProc = $eProc;
		$this->_checkoutHelper = $checkoutHelper;
		$this->_checkoutSession = $checkoutSession;
        $this->cart = $cart;
		parent::__construct($context, $data);
	}

	public function getEProcSession(){
		return $this->eProc->getEprocSession();
	}

	public function getEProcCollection(){
		return $this->eProc->getEProcCollection();
	}

	public function getCartData(){
		return $this->eProc->getCartData();
	}

	public function isPossibleOnepageCheckout(){
        return $this->_checkoutHelper->canOnepageCheckout();
    }

    public function getCheckoutUrl(){
        return $this->getUrl('checkout');
    }

    public function isDisabled(){
        return !$this->_checkoutSession->getQuote()->validateMinimumAmount();
    }


}
