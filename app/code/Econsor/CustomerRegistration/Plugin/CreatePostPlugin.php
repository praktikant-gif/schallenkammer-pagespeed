<?php

namespace Econsor\CustomerRegistration\Plugin;

use Magento\Customer\Controller\Account\CreatePost;
use Magento\Framework\Controller\AbstractResult;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;

class CreatePostPlugin
{
    /**
     *
     */
    const B2B_GROUP_ID = 4;

    const B2B_GROUP_ID_EU = 9;

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;
	
	protected $_request;
	protected $addressRepository;
	protected $customer;
	protected $storeManager;

    /**
     * AutoAssignGroup constructor.
     * @param \Magento\Framework\App\RequestInterface $request
     * @param CustomerRepositoryInterface $customerRepository
     * @param AddressRepositoryInterface $addressRepository
     */
    public function __construct(
        \Magento\Framework\App\RequestInterface $request,
        CustomerRepositoryInterface $customerRepository,
        AddressRepositoryInterface $addressRepository,
        \Magento\Customer\Model\Customer $customer,
        StoreManagerInterface $storeManager
    )
    {
        $this->_request = $request;
        $this->customerRepository = $customerRepository;
        $this->addressRepository = $addressRepository;
        $this->customer = $customer;
        $this->storeManager = $storeManager;
    }

    /**
     * @param CreatePost $subject
     * @param AbstractResult $result
     * @return AbstractResult
     */
    public function afterExecute(CreatePost $subject, AbstractResult $result): AbstractResult
    {
        $email = $subject->getRequest()->getParam('email');
        $dataProtection = $subject->getRequest()->getParam('data-protection')??'';
        $websiteId = $this->storeManager->getStore()->getWebsiteId();
        $customer = $this->customerRepository->get($email, $websiteId);

        if($dataProtection == "on"){
            $customer->setCustomAttribute('data_protection', '1');
            $this->customerRepository->save($customer);
        }else{
            $customer->setCustomAttribute('data_protection', '0');
            $this->customerRepository->save($customer);
        }

        /*$billingAddressId = $customer->getDefaultBilling();
        if($billingAddressId) {
            $billingAddress = $this->addressRepository->getById($billingAddressId);
            $country = $billingAddress->getCountryId();
            $company = $billingAddress->getCompany();
            $tax = $customer->getTaxvat();
            if($country == 'DE' && ($tax || $company)){
                if($customer->getGroupId() != 4){
                    $customer->setGroupId(self::B2B_GROUP_ID);
                    $this->customerRepository->save($customer);
                }
            }elseif($country != 'DE'){
                if($customer->getGroupId() != 4){
                    $customer->setGroupId(self::B2B_GROUP_ID_EU);
                    $this->customerRepository->save($customer);
                }
            }
        }*/
        
        return $result;
    }
}