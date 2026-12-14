<?php
namespace Econsor\Schallenkammer\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Customer\Model\Url as CustomerUrl;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Http\Context as HttpContext;
use Econsor\Schallenkammer\Encryption\AESUtils;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Econsor\Schallenkammer\Model\UserDataFactory;
use Magento\Framework\HTTP\ZendClientFactory;
use Magento\Customer\Model\Context;

class CustomerData implements ArgumentInterface
{
    /**
     * @var HttpContext
     */
    private $httpContext;

    /**
     * @var CustomerUrl
     */
    protected $customerUrl;

    /**
     * @var AESUtils
     */
    protected $aesUtils;

    /**
     * @var Session
     */
    protected $customerSession;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $customerRepository;

    /**
     * @var UserDataFactory
     */
    protected $userDataFactory;

    /**
     * @var ZendClientFactory
     */
    protected $httpClientFactory;

    /**
     * Constructor
     *
     * @param HttpContext $httpContext
     * @param Session $customerSession
     * @param CustomerUrl $customerUrl
     * @param AESUtils $aesUtils
     * @param CustomerRepositoryInterface $customerRepository
     * @param UserDataFactory $userDataFactory
     * @param ZendClientFactory $httpClientFactory
     */
    public function __construct(
        HttpContext $httpContext,
        Session $customerSession,
        CustomerUrl $customerUrl,
        AESUtils $aesUtils,
        CustomerRepositoryInterface $customerRepository,
        UserDataFactory $userDataFactory,
        ZendClientFactory $httpClientFactory
    ) {
        $this->httpContext = $httpContext;
        $this->customerSession = $customerSession;
        $this->customerUrl = $customerUrl;
        $this->aesUtils = $aesUtils;
        $this->customerRepository = $customerRepository;
        $this->userDataFactory = $userDataFactory;
        $this->httpClientFactory = $httpClientFactory;
    }

    public function isLoggedIn()
    {
        return $this->httpContext->getValue(Context::CONTEXT_AUTH);
    }

    public function getLoginUrl()
    {
        return $this->customerUrl->getLoginUrl();
    }

    public function getRegisterUrl()
    {
        return $this->customerUrl->getRegisterUrl();
    }

    public function getCustomerEmail()
    {
        if ($this->isLoggedIn()) {
            $customerId = $this->httpContext->getValue('customer_id');
            if ($customerId) {
                try {
                    $customer = $this->customerRepository->getById($customerId);
                    return $customer->getEmail();
                } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
                    return null;  
                }
            }
        }
        return null;
    }

    public function encryptData($data)
    {
        return urlencode($this->aesUtils->encrypt($data, $this->aesKey));
    }

    public function getAcceptedConditions(): bool
    {
        if ($this->isLoggedIn()) {
            $userData = $this->userDataFactory->create()->load($this->httpContext->getValue('customer_id'), 'customer_id');

            if ($userData->getId() && $userData->getAcceptedConditions() !== null) {
                return (bool)$userData->getAcceptedConditions();
            }
        }

        return false;
    }

    public function setAcceptedConditions(bool $accepted): bool
    {
        if (!$this->isLoggedIn()) {
            return false;
        }

        $customerId = $this->customerSession->getCustomerId();
        $userData = $this->userDataFactory->create()->load($customerId, 'customer_id');

        if (!$userData->getId()) {
            $userData->setCustomerId($customerId);
            $userData->setCreatedAt(date('Y-m-d H:i:s'));
        }

        $userData->setAcceptedConditions($accepted);
        $userData->setUpdatedAt(date('Y-m-d H:i:s'));
        $userData->save();

        return true;
    }

    public function logoutFromRemote()
    {
        try {
            $client = $this->httpClientFactory->create();
            $client->setUri('https://schallenkammer-embedded.partcommunity.com/3d-cad-models/logout');
            $client->setMethod(\Zend_Http_Client::POST);
            $response = $client->request();
            return $response->isSuccessful();
        } catch (\Exception $e) {
            return false;
        }
    }
}