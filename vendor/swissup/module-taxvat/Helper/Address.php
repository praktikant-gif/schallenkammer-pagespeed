<?php

namespace Swissup\Taxvat\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\Exception\NoSuchEntityException;

class Address extends AbstractHelper
{
    private $customerAccountManagement;

    private $lastAddress;

    public function __construct(
        Context $context,
        \Magento\Customer\Api\AccountManagementInterface $customerAccountManagement
    ) {
        parent::__construct($context);
        $this->customerAccountManagement = $customerAccountManagement;
    }

    public function getLastAddress()
    {
        return $this->lastAddress;
    }

    // Logic copied from Magento\Tax\Model\Calculation::getRateRequest()
    public function getAddressForTax($shippingAddress, $billingAddress, $store, $customerId)
    {
        $basedOn = $this->scopeConfig->getValue(
            \Magento\Tax\Model\Config::CONFIG_XML_PATH_BASED_ON,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $store
        );

        if ($basedOn !== 'shipping' && $basedOn !== 'billing') {
            return false;
        }

        if ($shippingAddress === false && $basedOn == 'shipping' ||
            $billingAddress === false && $basedOn == 'billing'
        ) {
            return false;
        }

        if ($basedOn == 'shipping') {
            $address = $shippingAddress;
        } else {
            $address = $billingAddress;
        }

        if ($address === null || !$address->getCountryId()) {
            if ($customerId) {
                try {
                    $defaultBilling = $this->customerAccountManagement->getDefaultBillingAddress($customerId);
                } catch (NoSuchEntityException $e) {
                }

                try {
                    $defaultShipping = $this->customerAccountManagement->getDefaultShippingAddress($customerId);
                } catch (NoSuchEntityException $e) {
                }

                if ($basedOn == 'billing' && isset($defaultBilling) && $defaultBilling->getCountryId()) {
                    $address = $defaultBilling;
                } elseif ($basedOn == 'shipping' && isset($defaultShipping) && $defaultShipping->getCountryId()) {
                    $address = $defaultShipping;
                }
            } else {
                if ($basedOn == 'billing' && $shippingAddress && $shippingAddress->getCountryId()) {
                    $address = $shippingAddress;
                } elseif ($basedOn == 'shipping' && $billingAddress && $billingAddress->getCountryId()) {
                    $address = $billingAddress;
                }
            }
        }

        $this->lastAddress = $address;

        return $address;
    }
}
