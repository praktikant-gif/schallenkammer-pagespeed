<?php

namespace CleverReach\CleverReachIntegration\Helper;

use Closure;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\CsrfValidator;
use Magento\Framework\App\RequestInterface;

/**
 * Class CsrfValidatorSkip
 *
 * @package CleverReach\CleverReachIntegration\Helper
 */
class CsrfValidatorSkip
{
    /**
     * @param CsrfValidator $subject
     * @param Closure $proceed
     * @param RequestInterface $request
     * @param ActionInterface $action
     */
    public function aroundValidate(
        $subject,
        Closure $proceed,
        $request,
        $action
    ): void {
        if ($request->getModuleName() === 'cleverreach') {
            return; // Skips CSRF check for CleverReach POST routes.
        }

        $proceed($request, $action);
    }
}
