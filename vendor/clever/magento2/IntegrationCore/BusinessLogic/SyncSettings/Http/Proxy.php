<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Http;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\DTO\SyncSettings;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Http\Proxy as BaseProxy;

class Proxy extends BaseProxy
{
    const CLASS_NAME = __CLASS__;

    /**
     * Updates sync settings.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\DTO\SyncSettings $settings
     *
     * @return void
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException
     */
    public function updateSyncSettings(SyncSettings $settings)
    {
        $this->post('oauth/settings.json', $settings->toArray());
    }
}
