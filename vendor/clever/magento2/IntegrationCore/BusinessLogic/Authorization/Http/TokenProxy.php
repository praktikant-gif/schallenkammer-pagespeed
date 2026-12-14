<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Http;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Http\Proxy;

/**
 * Class TokenProxy
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Http
 */
class TokenProxy extends Proxy
{
    /**
     * Class name.
     */
    const CLASS_NAME = __CLASS__;

    /**
     * Revokes access token by deleting it.
     *
     * @return void
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException
     */
    public function revoke()
    {
        $this->delete('oauth/token.json');
    }
}
