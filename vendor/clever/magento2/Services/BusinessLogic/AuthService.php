<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic;

use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\AuthorizationService;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Class AuthService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class AuthService extends AuthorizationService
{
    /**
     * @var Url
     */
    private $urlHelper;

    /**
     * AuthService constructor.
     *
     * @param Url $urlHelper
     */
    public function __construct(Url $urlHelper)
    {
        $this->urlHelper = $urlHelper;
    }

    /**
     * Retrieves authorization redirect url.
     *
     * @param bool $isRefresh Specifies whether url is retrieved for token refresh.
     *
     * @return string Authorization redirect url.
     *
     * @throws NoSuchEntityException
     */
    public function getRedirectURL($isRefresh = false): string
    {
        return $this->urlHelper->getFrontUrl('cleverreach/auth/callback/', ['isRefresh' => $isRefresh]);
    }
}
