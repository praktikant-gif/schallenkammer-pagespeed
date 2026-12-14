<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\Steps;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Contracts\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Http\UserProxy;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;
use CleverReach\CleverReachIntegration\Setup\Migration\Exceptions\FailedToExecuteMigrationStepException;
use Exception;

/**
 * Class SaveUserInfo
 *
 * @package CleverReach\CleverReachIntegration\Setup\Migration\Steps
 */
class SaveUserInfo extends Step
{
    /**
     * Save user info.
     *
     * @param DatabaseHandler $db
     *
     * @throws FailedToExecuteMigrationStepException
     */
    public function execute(DatabaseHandler $db): void
    {
        try {
            if ($this->getAuthService()->isOffline()) {
                return;
            }

            $userInfo = $this->getUserProxy()->getUserInfo();
            $userInfo->setLanguage($this->getUserProxy()->getUserLanguage($userInfo->getId() ?: 'en'));
            $this->getAuthService()->setUserInfo($userInfo);
        } catch (Exception $e) {
            throw new FailedToExecuteMigrationStepException(
                'Failed to execute SaveUserInfo step because: ' . $e->getMessage()
            );
        }
    }

    /**
     * @return AuthorizationService
     */
    private function getAuthService(): AuthorizationService
    {
        /** @var AuthorizationService $authService */
        $authService =  ServiceRegister::getService(AuthorizationService::class);

        return $authService;
    }

    /**
     * Retrieves User Proxy.
     *
     * @return UserProxy
     */
    private function getUserProxy(): UserProxy
    {
        /** @var UserProxy $userProxy */
        $userProxy = ServiceRegister::getService(UserProxy::CLASS_NAME);

        return $userProxy;
    }
}
