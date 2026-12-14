<?php
/**
 * Fatchip_DisableRestApi
 *
 * Blockiert REST-API-Requests, bevor sie verarbeitet werden, indem
 * Magento\Webapi\Controller\Rest\RequestValidator::validate() per
 * "before"-Plugin abgefangen wird.
 *
 * Konfigurierbar über Stores > Configuration > Advanced > Web API Security:
 *  - An/Aus-Schalter
 *  - Optionale IP-Whitelist (z. B. für eigenes Backend, Zahlungsanbieter-Callbacks)
 */

namespace Fatchip\DisableRestApi\Plugin;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Webapi\Exception as WebapiException;
use Magento\Framework\Webapi\Rest\Request;
use Magento\Webapi\Controller\Rest\RequestValidator;

class DisableRestApiPlugin
{
    private const XML_PATH_ENABLED = 'webapisec/disable_rest_api/enabled';
    private const XML_PATH_ALLOWED_IPS = 'webapisec/disable_rest_api/allowed_ips';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly RemoteAddress $remoteAddress
    ) {
    }

    /**
     * @param RequestValidator $subject
     * @param Request $request
     * @return void
     * @throws WebapiException
     */
    public function beforeValidate(RequestValidator $subject): void
    {
        if (!$this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED)) {
            return;
        }

        if ($this->isIpAllowed()) {
            return;
        }

        throw new WebapiException(
            __('The REST API is currently disabled on this store.'),
            0,
            WebapiException::HTTP_FORBIDDEN
        );
    }

    private function isIpAllowed(): bool
    {
        $allowedIpsRaw = (string) $this->scopeConfig->getValue(self::XML_PATH_ALLOWED_IPS);
        if (trim($allowedIpsRaw) === '') {
            return false;
        }

        $allowedIps = array_map('trim', explode(',', $allowedIpsRaw));
        $clientIp = $this->remoteAddress->getRemoteAddress();

        return $clientIp !== false && in_array($clientIp, $allowedIps, true);
    }
}
