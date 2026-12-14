<?php

namespace Swissup\Taxvat\Plugin\Model;

class TaxTotal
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

    public function afterCollect(
        \Magento\Quote\Model\Quote\Address\Total\AbstractTotal $subject,
        $result,
        \Magento\Quote\Model\Quote $quote,
        \Magento\Quote\Api\Data\ShippingAssignmentInterface $shippingAssignment,
        \Magento\Quote\Model\Quote\Address\Total $total
    ) {
        if (!$this->helper->canValidateVat()) {
            return $result;
        }

        $address = $this->addressHelper->getLastAddress();

        if ($address &&
            $address->getCountryId() &&
            $this->helper->isTaxFreeEnabled($address->getCountryId()) &&
            $this->helper->validateAddress($address, true)
        ) {
            $total->setTotalAmount('tax', 0);
            $total->setBaseTotalAmount('tax', 0);
        }

        return $result;
    }
}
