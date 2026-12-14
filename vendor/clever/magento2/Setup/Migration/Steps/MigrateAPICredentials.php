<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\Steps;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\DTO\AuthInfo;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Http\OauthStatusProxy;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;
use CleverReach\CleverReachIntegration\Setup\Migration\Exceptions\FailedToExecuteMigrationStepException;
use Exception;

/**
 * Class MigrateAPICredentials
 *
 * @package CleverReach\CleverReachIntegration\Setup\Migration\Steps
 */
class MigrateAPICredentials extends Step
{
    /**
     * Migrate user API credentials.
     *
     * @param DatabaseHandler $db
     *
     * @throws FailedToExecuteMigrationStepException
     * @throws QueryFilterInvalidParamException
     */
    public function execute(DatabaseHandler $db): void
    {
        try {
            $accessToken = $db->getConfigValue('CLEVERREACH_ACCESS_TOKEN');
            $refreshToken = $db->getConfigValue('CLEVERREACH_REFRESH_TOKEN');
            $expire = $db->getConfigValue('CLEVERREACH_ACCESS_TOKEN_EXPIRATION_TIME');

            $authInfo = new AuthInfo($accessToken, $refreshToken, $expire);

            $this->getAuthService()->setAuthInfo($authInfo);
        } catch (Exception $e) {
            throw new FailedToExecuteMigrationStepException(
                'Failed to execute migration step because: ' . $e->getMessage()
            );
        }

        $connectionStatus = $this->getOauthStatusProxy()->getConnectionStatus();

        if (!$connectionStatus->isConnected()) {
            $this->getAuthService()->setIsOffline(true);
        }
    }

    /**
     * Retrieves authorization service.
     *
     * @return AuthorizationService
     */
    private function getAuthService(): AuthorizationService
    {
        /** @var AuthorizationService $authorizationService */
        $authorizationService = ServiceRegister::getService(AuthorizationService::CLASS_NAME);

        return $authorizationService;
    }

    /**
     * @return OauthStatusProxy
     */
    private function getOauthStatusProxy(): OauthStatusProxy
    {
        /** @var OauthStatusProxy $oauthStatusProxy */
        $oauthStatusProxy = ServiceRegister::getService(OauthStatusProxy::CLASS_NAME);

        return $oauthStatusProxy;
    }
}
