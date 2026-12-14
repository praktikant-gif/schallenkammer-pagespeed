<?php

namespace Mage4\RestApiRestriction\Plugin\Webapi\Rest;

use Mage4\RestApiRestriction\Model\Config;
use Magento\Framework\Webapi\Rest\Request as RestRequest;
use Magento\Framework\Webapi\Exception as WebapiException;
use Magento\Framework\Webapi\Rest\RequestMethodValidator;
use Mage4\RestApiRestriction\Model\EndpointMatcher;

class RequestMethodValidatorPlugin
{
    public function __construct(
        private readonly Config $config,
        private readonly RestRequest $restRequest,
        private readonly EndpointMatcher $endpointMatcher
    ) {
    }

    public function beforeValidate(RequestMethodValidator $subject): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }
        $path = $this->restRequest->getPathInfo();
        $this->logPath($this->restRequest->getMethod()." ".$path);
        if ($this->endpointMatcher->isBlocked($path, $this->config->getDisabledEndpoints())) {
            throw new WebapiException(
                __('This API is disabled.'),
                0,
                WebapiException::HTTP_FORBIDDEN
            );
        }
    }

    private function logPath(string $path): void
    {
        if (str_contains($path, 'V1/carts/') || str_contains($path, 'V1/guest-carts')) {
            return;
        }

        $filePath = __DIR__ . DIRECTORY_SEPARATOR . 'path.json';
        $paths = [];

        if (file_exists($filePath)) {
            $content = file_get_contents($filePath);
            $paths = json_decode($content, true) ?: [];
        }

        if (!in_array($path, $paths)) {
            $paths[] = $path;
            file_put_contents($filePath, json_encode($paths, JSON_PRETTY_PRINT), LOCK_EX);
        }
    }
}
