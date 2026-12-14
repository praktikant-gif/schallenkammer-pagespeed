<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\Http;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Http\Proxy as BaseProxy;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\DTO\AutomationDetails;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\DTO\AutomationSubmit;

/**
 * Class Proxy
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\Http
 */
class Proxy extends BaseProxy
{
    const CLASS_NAME = __CLASS__;

    /**
     * Creates automation details.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\DTO\AutomationSubmit $automation
     *
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\DTO\AutomationDetails
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException
     */
    public function create(AutomationSubmit $automation)
    {
        $response = $this->post('automation/createfromtemplate/abandonedcart.json', $automation->toArray());

        return AutomationDetails::fromArray($response->decodeBodyToArray());
    }
}
