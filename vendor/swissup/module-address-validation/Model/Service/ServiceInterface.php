<?php

namespace Swissup\AddressValidation\Model\Service;

use Magento\Quote\Api\Data\AddressInterface;
use Swissup\AddressValidation\Model\Result;

interface ServiceInterface
{
    public function validate(AddressInterface $address): Result;
    public function canValidate(AddressInterface $address): bool;
}
