<?php

namespace Swissup\Taxvat\Plugin\Model;

class Subtotal
{
    private $helper;

    private $addressHelper;

    public function __construct(
        \Swissup\Taxvat\Helper\Data $helper,
        \Swissup\Taxvat\Helper\Address $addressHelper
    ) {
        $this->helper = $helper;
        $this->addressHelper = $addressHelper;
    }

    public function beforeCollect(
        \Magento\Tax\Model\Sales\Total\Quote\Subtotal $subject,
        \Magento\Quote\Model\Quote $quote
    ) {
        if ($this->helper->canValidateVat()) {
            $this->addressHelper->getAddressForTax(
                $quote->getShippingAddress(),
                $quote->getBillingAddress(),
                $quote->getStore(),
                $quote->getCustomer()->getId()
            );
        }
    }
}
