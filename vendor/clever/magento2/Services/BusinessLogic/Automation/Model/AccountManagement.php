<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Model;

use CleverReach\CleverReachIntegration\Observer\Automation\CheckoutObserver;
use Magento\Checkout\Model\Session;
use Magento\Customer\Model\AccountManagement as BaseAccountManagement;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Exception\LocalizedException;

class AccountManagement extends BaseAccountManagement
{
    /**
     * @param string $customerEmail
     * @param null $websiteId
     *
     * @return bool
     *
     * @throws LocalizedException
     */
    public function isEmailAvailable($customerEmail, $websiteId = null): bool
    {
        $objectManager = ObjectManager::getInstance();
        /** @var Session $session */
        $session = $objectManager->create(Session::class);

        if ($session && !empty($customerEmail)) {
            // @phpstan-ignore-next-line
            $session->setData(CheckoutObserver::CR_EMAL_SUFIX, $customerEmail);
        }

        return parent::isEmailAvailable($customerEmail, $websiteId);
    }
}
