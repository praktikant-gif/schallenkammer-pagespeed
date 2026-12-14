<?php

namespace Swissup\Taxvat\Model;

use Magento\Framework\DataObject;
use Magento\Framework\Exception\RemoteServiceUnavailableException;

class Validator
{
    private \Magento\Customer\Model\Vat $customerVat;

    private \Magento\Framework\App\CacheInterface $cache;

    private \Magento\Framework\HTTP\ClientFactory $httpClientFactory;

    private \Magento\Framework\Serialize\Serializer\Json $jsonSerializer;

    public function __construct(
        \Magento\Customer\Model\Vat $customerVat,
        \Magento\Framework\App\CacheInterface $cache,
        \Magento\Framework\HTTP\ClientFactory $httpClientFactory,
        \Magento\Framework\Serialize\Serializer\Json $jsonSerializer
    ) {
        $this->customerVat = $customerVat;
        $this->cache = $cache;
        $this->httpClientFactory = $httpClientFactory;
        $this->jsonSerializer = $jsonSerializer;
    }

    /**
     * Validate VAT number using VIES service
     *
     * @param  string $countryCode
     * @param  string $vatNumber
     * @return bool
     * @throws RemoteServiceUnavailableException
     */
    public function isValid($countryCode, $vatNumber)
    {
        if (!$countryCode || !$vatNumber) {
            return false;
        }

        $countryCode = strtoupper($countryCode);
        $vatNumber = strtoupper($vatNumber);
        $vatNumber = str_replace(['.', ',', '-', ' '], '', $vatNumber);

        $cacheKey = $this->getCacheKey($countryCode, $vatNumber);
        $result = $this->cache->load($cacheKey);

        if (!is_numeric($result)) {
            $result = $this->fetchIsValid($countryCode, $vatNumber);
            $this->cache->save((int) $result, $cacheKey, [], 60 * 10);
        }

        return (bool) $result;
    }

    /**
     * @param  string $countryCode
     * @param  string $vatNumber
     * @return bool
     * @throws RemoteServiceUnavailableException
     */
    private function fetchIsValid($countryCode, $vatNumber)
    {
        if (in_array($countryCode, ['GB', 'IM'])) {
            $result = $this->checkUkVatNumber($countryCode, $vatNumber);
        } else {
            $result = $this->customerVat->checkVatNumber($countryCode, $vatNumber);
        }

        if (!$result->getRequestSuccess()) {
            throw new RemoteServiceUnavailableException(
                __("VAT validation service is not available")
            );
        }

        return $result->getIsValid();
    }

    /**
     * @param string $countryCode
     * @param string $vatNumber
     * @return string
     */
    private function getCacheKey($countryCode, $vatNumber)
    {
        return 'swissup_taxvat_' . $countryCode . '_' . $vatNumber;
    }

    private function checkUkVatNumber($countryCode, $vatNumber)
    {
        $gatewayResponse = new DataObject([
            'is_valid' => false,
            'request_date' => '',
            'request_identifier' => '',
            'request_success' => false,
            'request_message' => __('Error during VAT Number verification.'),
        ]);
        $vatNumber = str_replace([' ', '-', 'GB', 'IM'], '', $vatNumber);
        $client = $this->httpClientFactory->create();
        $client->get("https://api.service.hmrc.gov.uk/organisations/vat/check-vat-number/lookup/{$vatNumber}");

        try {
            $data = $this->jsonSerializer->unserialize($client->getBody());
        } catch (\Exception $e) {
            return $gatewayResponse;
        }

        $gatewayResponse->setRequestSuccess(true);

        if ($client->getStatus() === 200) {
            $gatewayResponse->setIsValid(true);
            $gatewayResponse->setRequestDate($data['processingDate']);
            $gatewayResponse->setRequestMessage(__('VAT Number is valid.'));
        } elseif (isset($data['message'])) {
            $gatewayResponse->setRequestMessage($data['message']);
        }

        return $gatewayResponse;
    }
}
