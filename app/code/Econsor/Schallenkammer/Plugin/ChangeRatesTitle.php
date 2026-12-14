<?php

namespace Econsor\Schallenkammer\Plugin;

use Magento\OfflineShipping\Model\Carrier\Tablerate;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Shipping\Model\Rate\Result as RateResult;

/**
 * Class ChangeRatesPrice
 */
class ChangeRatesTitle
{

	protected $checkoutSession;

	public function __construct
	(
        \Magento\Checkout\Model\Session $checkoutSession    
    )
    {
        $this->checkoutSession = $checkoutSession;
    }

    public function afterCollectRates(Tablerate $subject, RateResult $result, RateRequest $request)
    {
    	$shippingAddress = $this->checkoutSession->getQuote()->getShippingAddress();
        if($shippingAddress->getCountryId() == 'DE'){
        	foreach ($result->getAllRates() as $method) {
	            $method->setMethodTitle(__('Deutschland bis 30 kg'));
	        }
        }elseif($shippingAddress->getCountryId() == "AT"){
	        foreach ($result->getAllRates() as $method) {
	            $method->setMethodTitle(__('Österreich bis 10 kg'));
	        }
        }

        return $result;
    }
}