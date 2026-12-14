<?php
namespace Econsor\Schallenkammer\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Directory\Model\Country;
use Magento\Directory\Model\CountryFactory;

class ObserverforAddCustomVariable implements ObserverInterface
{
	
    /**
     *
     * @param \Magento\Framework\Event\Observer $observer
     * @return void
     */
    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        /** @var \Magento\Framework\App\Action\Action $controller */
        $transport = $observer->getTransport();
        $order = $transport->getOrder();
        $shippingCountry = $order->getShippingAddress()->getCountryId();
        $transport['shipping_country_notCH'] = $shippingCountry!='CH';
        $transport['shipping_country_isCH'] = $shippingCountry=='CH';
    }


}
