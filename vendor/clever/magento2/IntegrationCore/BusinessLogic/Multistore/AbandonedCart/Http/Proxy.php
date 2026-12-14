<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Http;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Http\Proxy as BaseProxy;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\DTO\Trigger;

class Proxy extends BaseProxy
{
    const CLASS_NAME = __CLASS__;

    /**
     * Triggers abandoned cart automation.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\DTO\Trigger $trigger
     *
     * @return void
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException
     */
    public function trigger(Trigger $trigger)
    {
        $this->post('trigger/abandonedcart.json', $trigger->toArray());
    }
}
