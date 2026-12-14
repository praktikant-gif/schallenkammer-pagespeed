<?php

namespace Swissup\CheckoutFields\Observer\Backend;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class SaveDataToSession implements ObserverInterface
{
    public function execute(Observer $observer)
    {
        $data = $observer->getRequestModel()->getPost('order');

        if (!empty($data['swissup_checkout_fields'])) {
            $observer->getSession()->setSwissupCheckoutFieldsData($data['swissup_checkout_fields']);
        }
    }
}
