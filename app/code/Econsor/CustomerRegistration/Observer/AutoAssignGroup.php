<?php


namespace Econsor\CustomerRegistration\Observer;

use Magento\Checkout\Controller\Cart\Add;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\AddressRepositoryInterface;

/**
 * Class AutoAssignGroup
 * @package Econsor\CustomerRegistration\Observer
 * @author Max Herber <max.herber@econsor.de>
 */
class AutoAssignGroup implements ObserverInterface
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
	

    /**
     * AutoAssignGroup constructor.
     * @param \Magento\Framework\App\RequestInterface $request
     * @param CustomerRepositoryInterface $customerRepository
     * @param AddressRepositoryInterface $addressRepository
     */
    public function __construct(
        \Magento\Framework\App\RequestInterface $request,
        CustomerRepositoryInterface $customerRepository,
        AddressRepositoryInterface $addressRepository
    )
    {
        $this->_request = $request;
        $this->customerRepository = $customerRepository;
        $this->addressRepository = $addressRepository;
    }

    /**
     * @param Observer $observer
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\State\InputMismatchException
     */
    public function execute(Observer $observer)
    {
        $id = $observer->getEvent()->getCustomer()->getId();
        $customer = $this->customerRepository->getById($id);

        $billingAddressId = $observer->getEvent()->getCustomer()->getDefaultBilling();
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
        }

    }
}
