<?php
namespace Magecomp\Hcaptcha\Model\Provider\Response;

use Magento\Framework\App\RequestInterface;
use Magecomp\Hcaptcha\Api\ValidateInterface;
use Magecomp\Hcaptcha\Model\Provider\ResponseProviderInterface;

class DefaultResponseProvider implements ResponseProviderInterface
{
    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * DefaultResponseProvider constructor.
     * @param RequestInterface $request
     */
    public function __construct(RequestInterface $request)
    {
        $this->request = $request;
    }

    /**
     * @return string
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function execute()
    {
        return $this->request->getParam(ValidateInterface::PARAM_HCAPTCHA_RESPONSE);
    }
}
