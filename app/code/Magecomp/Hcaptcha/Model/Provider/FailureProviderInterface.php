<?php

namespace Magecomp\Hcaptcha\Model\Provider;

use Magento\Framework\App\ResponseInterface;

interface FailureProviderInterface
{
    /**
     * @param ResponseInterface $response
     * @return void
     */
    public function execute(ResponseInterface $response = null);
}
