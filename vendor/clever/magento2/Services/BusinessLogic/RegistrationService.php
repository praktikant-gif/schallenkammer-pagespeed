<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Contracts\RegistrationService as BaseRegistrationService;
use Magento\Backend\Model\Auth\Session;
use Magento\Directory\Model\CountryFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Store\Model\Information;
use Magento\Store\Model\ScopeInterface;

/**
 * Class RegistrationService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class RegistrationService implements BaseRegistrationService
{
    /**
     * @var CountryFactory
     */
    private $countryFactory;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * RegistrationService constructor.
     *
     * @param CountryFactory $countryFactory
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        CountryFactory $countryFactory,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->countryFactory = $countryFactory;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @inheritDoc
     */
    public function getData(): string
    {
        $countryCode = $this->scopeConfig->getValue(
            Information::XML_PATH_STORE_INFO_COUNTRY_CODE,
            ScopeInterface::SCOPE_STORE
        );

        $country = $countryCode ? $this->countryFactory->create()->loadByCode($countryCode)->getName() : '';

        $om = ObjectManager::getInstance();
        /** @var Session $session */
        $session = $om->get(Session::class);
        $user = $session->getUser();

        $registerData = [];

        if (!empty($user)) {
            $registerData = [
                'email' => $user->getEmail(),
                'firstname' => $user->getFirstName(),
                'lastname' => $user->getLastName(),
                'company' => $this->scopeConfig->getValue(
                    Information::XML_PATH_STORE_INFO_NAME,
                    ScopeInterface::SCOPE_STORE
                ),
                'street' => $this->scopeConfig->getValue(
                    Information::XML_PATH_STORE_INFO_STREET_LINE1,
                    ScopeInterface::SCOPE_STORE
                ) . $this->scopeConfig->getValue(
                    Information::XML_PATH_STORE_INFO_STREET_LINE2,
                    ScopeInterface::SCOPE_STORE
                ),
                'zip' => $this->scopeConfig->getValue(
                    Information::XML_PATH_STORE_INFO_POSTCODE,
                    ScopeInterface::SCOPE_STORE
                ),
                'city' => $this->scopeConfig->getValue(
                    Information::XML_PATH_STORE_INFO_CITY,
                    ScopeInterface::SCOPE_STORE
                ),
                'country' => $country,
                'phone' => $this->scopeConfig->getValue(
                    Information::XML_PATH_STORE_INFO_PHONE,
                    ScopeInterface::SCOPE_STORE
                ),
            ];
        }

        return base64_encode((string)json_encode($registerData));
    }
}
