<?php

/**
 *
 */

namespace Econsor\Schallenkammer\Block\Checkout;

use \Magento\Checkout\Model\Session;

class CartSurcharge extends \Magento\Framework\View\Element\Template
{

	public function __construct(
		Session $checkoutSession,
	    \Magento\Framework\View\Element\Template\Context $context,
        array $data = []
	) {
		$this->checkoutSession = $checkoutSession;
        parent::__construct($context, $data);
	}

	public function getIsSurchargeApplied(){
		$quote = $this->checkoutSession->getQuote();

		if($quote->getSubtotal() < 30)
		{
			return true;
		}else{
			return false;
		}
	}


}