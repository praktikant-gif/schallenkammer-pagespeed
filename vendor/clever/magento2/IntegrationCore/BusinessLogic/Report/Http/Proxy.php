<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Report\Http;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Report\DTO\Report;

/**
 * Class Proxy
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Report\Http
 */
class Proxy extends \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Http\Proxy
{
    const CLASS_NAME = __CLASS__;

    /**
     * Returns certain report
     *
     * @param string $mailingId id of mailing
     *
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Report\DTO\Report
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException
     */
    public function getReport($mailingId)
    {
        $response = $this->get("reports.json/$mailingId");

        return Report::fromArray($response->decodeBodyToArray());
    }
}
