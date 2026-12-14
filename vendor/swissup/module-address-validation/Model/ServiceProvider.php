<?php

namespace Swissup\AddressValidation\Model;

use Magento\Framework\ObjectManagerInterface;
use Swissup\AddressValidation\Model\Service\ServiceInterface;

class ServiceProvider
{
    private $objectManager;

    public function __construct(ObjectManagerInterface $objectManager)
    {
        $this->objectManager = $objectManager;
    }

    public function getService(): ServiceInterface
    {
        return $this->objectManager->get(\Swissup\AddressValidation\Model\Service\Usps::class);
    }
}
