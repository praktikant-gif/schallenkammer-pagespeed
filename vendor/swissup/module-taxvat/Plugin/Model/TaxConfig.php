<?php

namespace Swissup\Taxvat\Plugin\Model;

class TaxConfig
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

    public function afterDiscountTax(
        \Magento\Tax\Model\Config $subject,
        $result
    ) {
        $discountTaxOverride = $this->helper->getDiscountTax();

        if (!$result || $discountTaxOverride === 'default' || !$this->helper->canValidateVat()) {
            return $result;
        }

        $address = $this->addressHelper->getLastAddress();

        if ($address &&
            $address->getCountryId() &&
            $this->helper->isTaxFreeEnabled($address->getCountryId()) &&
            $this->helper->validateAddress($address, true)
        ) {
            $result = !!$discountTaxOverride;
        }

        return $result;
    }
}
