<?php
namespace Econsor\Schallenkammer\Controller\Account;

use Magento\Customer\Controller\Account\Logout as OriginalLogout;
use Magento\Framework\App\Action\Context;
use Magento\Customer\Model\Session;
use Econsor\Schallenkammer\ViewModel\CustomerData;

class Logout extends OriginalLogout
{
    protected $customerData;

    public function __construct(
        Context $context,
        Session $customerSession,
        CustomerData $customerData
    ) {
        $this->customerData = $customerData;
        parent::__construct($context, $customerSession);
    }

    public function execute()
    {
        return parent::execute();
    }
}