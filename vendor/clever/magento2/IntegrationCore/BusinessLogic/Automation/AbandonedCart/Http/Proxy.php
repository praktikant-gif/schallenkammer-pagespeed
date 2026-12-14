<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Http;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCart;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCartSubmit;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCartTrigger;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Http\Proxy as BaseProxy;

class Proxy extends BaseProxy
{
    const CLASS_NAME = __CLASS__;

    /**
     * Creates automation abandoned cart automation chain.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCartSubmit $chain
     *
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCart
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException
     */
    public function createAbandonedCartChain(AbandonedCartSubmit $chain)
    {
        $response = $this->post('automation/createfromtemplate/abandonedcart.json', $chain->toArray());

        return AbandonedCart::fromArray($response->decodeBodyToArray());
    }

    /**
     * Triggers abandoned cart.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCartTrigger $trigger
     *
     * @return void
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException
     */
    public function triggerAbandonedCart(AbandonedCartTrigger $trigger)
    {
        $this->post('trigger/abandonedcart.json', $trigger->toArray());
    }
}
