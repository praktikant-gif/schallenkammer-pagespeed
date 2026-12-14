<?php

namespace CleverReach\CleverReachIntegration\Helper;

use Closure;
use Magento\Framework\App\RequestInterface;

/**
 * Class XFrameOptionWrapper
 *
 * @package CleverReach\CleverReachIntegration\Helper
 */
class XFrameOptionWrapper
{
    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * XFrameOptionWrapper constructor.
     *
     * @param RequestInterface $request
     */
    public function __construct(RequestInterface $request)
    {
        $this->request = $request;
    }

    /**
     * @param mixed $subject
     * @param Closure $proceed
     *
     * @return mixed|string
     */
    public function aroundGetValue($subject, Closure $proceed)
    {
        if ($this->request->getModuleName() === 'cleverreach' && $this->request->getActionName() === 'callback') {
            return 'ALLOWALL';
        }

        return $proceed();
    }
}
