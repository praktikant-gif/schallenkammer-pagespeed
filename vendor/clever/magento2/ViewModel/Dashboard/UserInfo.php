<?php

namespace CleverReach\CleverReachIntegration\ViewModel\Dashboard;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Contracts\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveUserInfoException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\AuthService;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class UserInfo
 *
 * @package CleverReach\CleverReachIntegration\ViewModel\Dashboard
 */
class UserInfo implements ArgumentInterface
{
    /**
     * @var \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\DTO\UserInfo
     */
    private $userInfo;

    /**
     * UserInfo constructor.
     *
     * @throws FailedToRetrieveUserInfoException
     * @throws QueryFilterInvalidParamException
     */
    public function __construct()
    {
        $this->userInfo = $this->getAuthService()->getUserInfo();
    }

    /**
     * @return string
     */
    public function getId(): string
    {
        return $this->userInfo->getId();
    }

    /**
     * @return string
     */
    public function getEmail(): string
    {
        return $this->userInfo->getEmail();
    }

    /**
     * Returns Auth service
     *
     * @return AuthService
     */
    private function getAuthService(): AuthService
    {
        /** @var AuthService $authService */
        $authService = ServiceRegister::getService(AuthorizationService::CLASS_NAME);

        return $authService;
    }
}
